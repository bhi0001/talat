<?php

namespace App\Services;

use App\Models\CorpusEntry;
use App\Models\CorpusImport;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CorpusImportService
{
    private const REQUIRED_COLUMNS = [
        'id',
        'idx',
        'ar',
        'fr',
        'status',
        'domain',
        'quality_score',
        'issues',
        'suggestions',
    ];

    public function __construct(
        private readonly CorpusPairIdentityService $identity
    ) {
    }

    public function import(
        string $filePath,
        int $userId,
        string $originalFilename,
        ?string $storedPath = null
    ): CorpusImport {

        $import = CorpusImport::create([
            'user_id' => $userId,
            'filename' => $originalFilename,
            'stored_path' => $storedPath,
            'status' => 'processing',
        ]);

        $handle = null;

        try {

            $handle = fopen(
                $filePath,
                'r'
            );

            if ($handle === false) {
                throw new RuntimeException(
                    'Impossible d’ouvrir le fichier CSV.'
                );
            }

            /*
             * En-tête CSV.
             */
            $headers = fgetcsv(
                $handle,
                0,
                ';'
            );

            if ($headers === false) {
                throw new RuntimeException(
                    'Impossible de lire l’en-tête du fichier CSV.'
                );
            }

            /*
             * Suppression éventuelle du BOM UTF-8.
             */
            $headers[0] = preg_replace(
                '/^\xEF\xBB\xBF/',
                '',
                $headers[0]
            );

            $headers = array_map(
                static fn ($value) =>
                    trim((string) $value),
                $headers
            );

            /*
             * Vérification des colonnes obligatoires.
             */
            $missingColumns = array_diff(
                self::REQUIRED_COLUMNS,
                $headers
            );

            if (! empty($missingColumns)) {
                throw new RuntimeException(
                    'Colonnes manquantes : '
                    . implode(
                        ', ',
                        $missingColumns
                    )
                );
            }

            /*
             * Chargement des identités déjà présentes.
             *
             * pair_hash est désormais la référence officielle.
             */
            $existingHashes = [];

            CorpusEntry::query()
                ->whereNotNull('pair_hash')
                ->select([
                    'id',
                    'pair_hash',
                ])
                ->orderBy('id')
                ->chunkById(
                    1000,
                    function ($entries) use (
                        &$existingHashes
                    ) {
                        foreach ($entries as $entry) {
                            $existingHashes[
                                (string) $entry->pair_hash
                            ] = true;
                        }
                    }
                );

            $totalRows = 0;
            $importedRows = 0;
            $duplicateRows = 0;
            $rejectedRows = 0;

            $batch = [];

            DB::beginTransaction();

            /*
             * Lecture du fichier.
             */
            while (
                ($row = fgetcsv(
                    $handle,
                    0,
                    ';'
                )) !== false
            ) {

                $totalRows++;

                /*
                 * Ligne vide.
                 */
                if ($this->isEmptyRow($row)) {
                    $rejectedRows++;
                    continue;
                }

                /*
                 * Nombre de colonnes incorrect.
                 */
                if (
                    count($row)
                    !== count($headers)
                ) {
                    $rejectedRows++;
                    continue;
                }

                $data = array_combine(
                    $headers,
                    $row
                );

                if ($data === false) {
                    $rejectedRows++;
                    continue;
                }

                /*
                 * Nettoyage des textes réellement enregistrés.
                 *
                 * Attention :
                 * cleanText() ne remplace pas la normalisation
                 * canonique utilisée pour pair_hash.
                 */
                $ar = $this->cleanText(
                    $data['ar'] ?? ''
                );

                $fr = $this->cleanText(
                    $data['fr'] ?? ''
                );

                if (
                    $ar === ''
                    || $fr === ''
                ) {
                    $rejectedRows++;
                    continue;
                }

                /*
                 * UTF-8 obligatoire.
                 */
                if (
                    ! mb_check_encoding(
                        $ar,
                        'UTF-8'
                    )
                    || ! mb_check_encoding(
                        $fr,
                        'UTF-8'
                    )
                ) {
                    $rejectedRows++;
                    continue;
                }

                /*
                 * Identité officielle KÉLOU.
                 */
                $hash =
                    $this->identity->hash(
                        $ar,
                        $fr
                    );

                /*
                 * Cette vérification couvre :
                 *
                 * 1. les paires déjà présentes dans la base ;
                 * 2. les doublons internes au fichier courant.
                 */
                if (
                    isset(
                        $existingHashes[$hash]
                    )
                ) {
                    $duplicateRows++;
                    continue;
                }

                /*
                 * On réserve immédiatement l'identité afin que
                 * la même paire rencontrée plus loin dans le
                 * fichier soit détectée.
                 */
                $existingHashes[$hash] = true;

                /*
                 * Statut.
                 */
                $status = trim(
                    $data['status']
                    ?? 'pending'
                );

                if (
                    ! in_array(
                        $status,
                        [
                            'pending',
                            'validated',
                            'rejected',
                        ],
                        true
                    )
                ) {
                    $status = 'pending';
                }

                /*
                 * Domaine.
                 */
                $domain = trim(
                    $data['domain']
                    ?? 'non_classe'
                );

                if ($domain === '') {
                    $domain = 'non_classe';
                }

                /*
                 * Score qualité.
                 */
                $qualityScore =
                    $this->nullableFloat(
                        $data['quality_score']
                        ?? null
                    );

                /*
                 * Préparation du batch.
                 *
                 * pair_hash doit être fourni explicitement car
                 * CorpusEntry::insert() ne déclenche pas les
                 * événements Eloquent.
                 */
                $batch[] = [
                    'external_id' =>
                        $this->nullableText(
                            $data['id']
                            ?? null
                        ),

                    'idx' =>
                        $this->nullableInteger(
                            $data['idx']
                            ?? null
                        ),

                    'ar_td_latin' =>
                        $ar,

                    'fr' =>
                        $fr,

                    'pair_hash' =>
                        $hash,

                    'status' =>
                        $status,

                    'domain' =>
                        $domain,

                    'register' =>
                        'general',

                    'quality_score' =>
                        $qualityScore,

                    'issues' =>
                        $this->nullableText(
                            $data['issues']
                            ?? null
                        ),

                    'suggestions' =>
                        $this->nullableText(
                            $data['suggestions']
                            ?? null
                        ),

                    'source' =>
                        $originalFilename,

                    'source_type' =>
                        'csv',

                    'created_by' =>
                        $userId,

                    'validated_by' =>
                        $status === 'validated'
                            ? $userId
                            : null,

                    'validated_at' =>
                        $status === 'validated'
                            ? now()
                            : null,

                    'created_at' =>
                        now(),

                    'updated_at' =>
                        now(),
                ];

                /*
                 * Insertion par lots.
                 */
                if (
                    count($batch)
                    >= 500
                ) {
                    CorpusEntry::insert(
                        $batch
                    );

                    $importedRows +=
                        count($batch);

                    $batch = [];
                }
            }

            /*
             * Dernier lot.
             */
            if (! empty($batch)) {
                CorpusEntry::insert(
                    $batch
                );

                $importedRows +=
                    count($batch);
            }

            /*
             * Statistiques de l'import.
             */
            $import->update([
                'total_rows' =>
                    $totalRows,

                'imported_rows' =>
                    $importedRows,

                'duplicate_rows' =>
                    $duplicateRows,

                'rejected_rows' =>
                    $rejectedRows,

                'status' =>
                    'completed',

                'error_message' =>
                    null,
            ]);

            DB::commit();

            if (
                is_resource($handle)
            ) {
                fclose($handle);
                $handle = null;
            }

            return $import->fresh();

        } catch (\Throwable $e) {

            if (
                is_resource($handle)
            ) {
                fclose($handle);
            }

            if (
                DB::transactionLevel()
                > 0
            ) {
                DB::rollBack();
            }

            $import->update([
                'status' =>
                    'failed',

                'error_message' =>
                    $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Nettoyage léger du texte réellement stocké.
     */
    private function cleanText(
        ?string $value
    ): string {
        $value = trim(
            (string) $value
        );

        return preg_replace(
            '/\s+/u',
            ' ',
            $value
        ) ?? $value;
    }

    private function nullableText(
        mixed $value
    ): ?string {
        $value = trim(
            (string) $value
        );

        return $value === ''
            ? null
            : $value;
    }

    private function nullableInteger(
        mixed $value
    ): ?int {
        if (
            $value === null
            || trim((string) $value)
                === ''
        ) {
            return null;
        }

        return is_numeric($value)
            ? (int) $value
            : null;
    }

    private function nullableFloat(
        mixed $value
    ): ?float {
        if (
            $value === null
            || trim((string) $value)
                === ''
        ) {
            return null;
        }

        $value = str_replace(
            ',',
            '.',
            (string) $value
        );

        return is_numeric($value)
            ? round(
                (float) $value,
                2
            )
            : null;
    }

    private function isEmptyRow(
        array $row
    ): bool {
        foreach ($row as $value) {
            if (
                trim((string) $value)
                !== ''
            ) {
                return false;
            }
        }

        return true;
    }
}
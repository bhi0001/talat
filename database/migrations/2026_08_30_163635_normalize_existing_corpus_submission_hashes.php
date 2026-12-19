<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Migration corrective des anciennes lignes de corpus_submissions.
     *
     * Objectifs :
     * - recalculer source_normalized avec la convention canonique KÉLOU ;
     * - recalculer pair_hash avec la même convention que CorpusPairIdentityService ;
     * - renseigner imported_at pour les imports historiques lorsque cette
     *   information manque encore.
     *
     * Cette migration ne modifie PAS corpus_entries.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $submissions = DB::table('corpus_submissions')
                ->orderBy('id')
                ->get([
                    'id',
                    'source',
                    'target_fr',
                    'status',
                    'validated_at',
                    'imported_at',
                    'created_at',
                    'updated_at',
                ]);

            $canonicalHashes = [];

            foreach ($submissions as $submission) {
                $source = (string) $submission->source;
                $target = (string) $submission->target_fr;

                $sourceNormalized = $this->normalize($source);
                $pairHash = $this->makePairHash($source, $target);

                /*
                 * Contrôle défensif :
                 * si plusieurs soumissions historiques représentent
                 * exactement la même paire canonique, la migration s'arrête
                 * afin qu'une décision humaine puisse être prise.
                 */
                if (isset($canonicalHashes[$pairHash])) {
                    throw new RuntimeException(
                        sprintf(
                            'Migration interrompue : les soumissions #%d et #%d représentent la même paire canonique.',
                            $canonicalHashes[$pairHash],
                            $submission->id
                        )
                    );
                }

                $canonicalHashes[$pairHash] = $submission->id;

                $updates = [
                    'source_normalized' => $sourceNormalized,
                    'pair_hash' => $pairHash,
                ];

                /*
                 * Pour une ligne déjà marquée "imported" avant l'introduction
                 * de imported_at, l'horodatage exact de l'import n'existe pas.
                 *
                 * updated_at constitue ici la meilleure trace historique
                 * disponible. À défaut, validated_at puis created_at sont
                 * utilisés. now() n'est qu'un dernier recours.
                 *
                 * Il s'agit donc d'un horodatage historique reconstruit,
                 * et non d'une nouvelle opération d'import.
                 */
                if (
                    $submission->status === 'imported'
                    && $submission->imported_at === null
                ) {
                    $updates['imported_at'] =
                        $submission->updated_at
                        ?? $submission->validated_at
                        ?? $submission->created_at
                        ?? now();
                }

                DB::table('corpus_submissions')
                    ->where('id', $submission->id)
                    ->update($updates);
            }
        });
    }

    /**
     * Cette correction de données est volontairement irréversible.
     *
     * Les anciens hashes utilisaient une convention devenue obsolète et
     * leurs valeurs originales ne sont pas conservées. Restaurer ces valeurs
     * lors d'un rollback réintroduirait l'incohérence que cette migration
     * corrige précisément.
     */
    public function down(): void
    {
        // Aucun rollback de données volontaire.
    }

    /**
     * Normalisation canonique identique à CorpusPairIdentityService :
     * - trim ;
     * - espaces internes réduits à un seul ;
     * - Unicode NFC si l'extension intl est disponible ;
     * - passage en minuscules UTF-8.
     */
    private function normalize(string $text): string
    {
        $text = trim($text);

        $text = preg_replace(
            '/\s+/u',
            ' ',
            $text
        ) ?? $text;

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize(
                $text,
                \Normalizer::FORM_C
            );

            if ($normalized !== false) {
                $text = $normalized;
            }
        }

        return mb_strtolower(
            $text,
            'UTF-8'
        );
    }

    /**
     * Hash canonique KÉLOU.
     *
     * IMPORTANT :
     * le séparateur est le caractère NUL "\0",
     * comme dans CorpusPairIdentityService.
     */
    private function makePairHash(
        string $source,
        string $target
    ): string {
        return hash(
            'sha256',
            $this->normalize($source)
            . "\0"
            . $this->normalize($target)
        );
    }
};

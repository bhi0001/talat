<?php

namespace App\Services;

use App\Models\DatasetSplitEntry;
use App\Models\DatasetVersion;
use App\Models\PreprocessedEntry;
use App\Models\PreprocessingRun;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PreprocessingService
{
    private const MIN_WORDS = 5;
    private const MAX_LENGTH_RATIO = 3.0;

    public function process(
        DatasetVersion $version,
        int $userId,
        array $options = []
    ): PreprocessingRun {
        $normalizeSpaces = (bool) (
            $options['normalize_spaces'] ?? true
        );

        $lowercaseSource = (bool) (
            $options['lowercase_source'] ?? false
        );

        $lowercaseTarget = (bool) (
            $options['lowercase_target'] ?? false
        );

        if ($version->total_entries <= 0) {
            throw new RuntimeException(
                'Cette version du dataset ne contient aucune paire.'
            );
        }

        $run = PreprocessingRun::create([
            'dataset_version_id' => $version->id,
            'name' => 'PREPROCESS-'
                . $version->name
                . '-'
                . now()->format('Ymd-His'),
            'normalize_spaces' => $normalizeSpaces,
            'lowercase_source' => $lowercaseSource,
            'lowercase_target' => $lowercaseTarget,
            'total_entries' => $version->total_entries,
            'processed_entries' => 0,
            'flagged_entries' => 0,
            'generated_by' => $userId,
            'generated_at' => now(),
        ]);

        $processedCount = 0;
        $flaggedCount = 0;

        try {
            DB::beginTransaction();

            DatasetSplitEntry::query()
                ->with('corpusEntry')
                ->where('dataset_version_id', $version->id)
                ->orderBy('id')
                ->chunk(
                    500,
                    function ($rows) use (
                        $run,
                        $normalizeSpaces,
                        $lowercaseSource,
                        $lowercaseTarget,
                        &$processedCount,
                        &$flaggedCount
                    ) {
                        $batch = [];

                        foreach ($rows as $row) {
                            $entry = $row->corpusEntry;

                            if (! $entry) {
                                continue;
                            }

                            $source = (string) $entry->ar_td_latin;
                            $target = (string) $entry->fr;

                            if ($normalizeSpaces) {
                                $source = $this->normalizeSpaces($source);
                                $target = $this->normalizeSpaces($target);
                            }

                            if ($lowercaseSource) {
                                $source = mb_strtolower($source, 'UTF-8');
                            }

                            if ($lowercaseTarget) {
                                $target = mb_strtolower($target, 'UTF-8');
                            }

                            $sourceWords = $this->countWords($source);
                            $targetWords = $this->countWords($target);

                            $flags = $this->detectFlags(
                                $source,
                                $target,
                                $sourceWords,
                                $targetWords
                            );

                            $severity = $this->resolveSeverity($flags);
                            $isFlagged = $severity !== 'clean';

                            if ($isFlagged) {
                                $flaggedCount++;
                            }

                            $processedCount++;

                            $batch[] = [
                                'preprocessing_run_id' => $run->id,
                                'corpus_entry_id' => $entry->id,
                                'split' => $row->split,
                                'source_text' => $source,
                                'target_text' => $target,
                                'source_words' => $sourceWords,
                                'target_words' => $targetWords,
                                'is_flagged' => $isFlagged,
                                'severity' => $severity,
                                'flag_reason' => $isFlagged
                                    ? json_encode(
                                        $flags,
                                        JSON_UNESCAPED_UNICODE
                                    )
                                    : null,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }

                        if (! empty($batch)) {
                            PreprocessedEntry::insert($batch);
                        }
                    }
                );

            $run->update([
                'processed_entries' => $processedCount,
                'flagged_entries' => $flaggedCount,
            ]);

            DB::commit();

            return $run->fresh();

        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            $run->delete();

            throw $e;
        }
    }

    private function normalizeSpaces(string $text): string
    {
        $text = trim($text);

        $normalized = preg_replace(
            '/\s+/u',
            ' ',
            $text
        );

        return $normalized ?? $text;
    }

    private function countWords(string $text): int
    {
        $text = trim($text);

        if ($text === '') {
            return 0;
        }

        $parts = preg_split(
            '/\s+/u',
            $text,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        return is_array($parts)
            ? count($parts)
            : 0;
    }

    private function detectFlags(
        string $source,
        string $target,
        int $sourceWords,
        int $targetWords
    ): array {
        $flags = [];

        if (trim($source) === '') {
            $flags[] = [
                'code' => 'EMPTY_SOURCE',
                'severity' => 'blocking',
                'message' => 'Le texte source est vide.',
            ];
        }

        if (trim($target) === '') {
            $flags[] = [
                'code' => 'EMPTY_TARGET',
                'severity' => 'blocking',
                'message' => 'La traduction française est vide.',
            ];
        }

        if (
            $sourceWords > 0
            && $sourceWords < self::MIN_WORDS
        ) {
            $flags[] = [
                'code' => 'SHORT_SOURCE',
                'severity' => 'warning',
                'message' =>
                    'La phrase source contient moins de '
                    . self::MIN_WORDS
                    . ' mots.',
            ];
        }

        if (
            $targetWords > 0
            && $targetWords < self::MIN_WORDS
        ) {
            $flags[] = [
                'code' => 'SHORT_TARGET',
                'severity' => 'warning',
                'message' =>
                    'La traduction française contient moins de '
                    . self::MIN_WORDS
                    . ' mots.',
            ];
        }

        if (
            $sourceWords > 0
            && $targetWords > 0
        ) {
            $ratio = max(
                $sourceWords / $targetWords,
                $targetWords / $sourceWords
            );

            if ($ratio > self::MAX_LENGTH_RATIO) {
                $flags[] = [
                    'code' => 'LENGTH_RATIO',
                    'severity' => 'warning',
                    'message' =>
                        'Le rapport de longueur entre la source '
                        . 'et la cible paraît inhabituel.',
                    'ratio' => round($ratio, 2),
                ];
            }
        }

        if (
            preg_match(
                '/[\x00-\x08\x0B\x0C\x0E-\x1F]/u',
                $source
            )
        ) {
            $flags[] = [
                'code' => 'CONTROL_SOURCE',
                'severity' => 'blocking',
                'message' =>
                    'Le texte source contient des caractères de contrôle.',
            ];
        }

        if (
            preg_match(
                '/[\x00-\x08\x0B\x0C\x0E-\x1F]/u',
                $target
            )
        ) {
            $flags[] = [
                'code' => 'CONTROL_TARGET',
                'severity' => 'blocking',
                'message' =>
                    'La traduction contient des caractères de contrôle.',
            ];
        }

        if (! mb_check_encoding($source, 'UTF-8')) {
            $flags[] = [
                'code' => 'INVALID_SOURCE_ENCODING',
                'severity' => 'blocking',
                'message' =>
                    'L’encodage du texte source est invalide.',
            ];
        }

        if (! mb_check_encoding($target, 'UTF-8')) {
            $flags[] = [
                'code' => 'INVALID_TARGET_ENCODING',
                'severity' => 'blocking',
                'message' =>
                    'L’encodage de la traduction est invalide.',
            ];
        }

        return $flags;
    }

    private function resolveSeverity(array $flags): string
    {
        if (empty($flags)) {
            return 'clean';
        }

        foreach ($flags as $flag) {
            if (
                ($flag['severity'] ?? null)
                === 'blocking'
            ) {
                return 'blocking';
            }
        }

        return 'warning';
    }
}
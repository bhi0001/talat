<?php

namespace App\Services;

use App\Models\CorpusEntry;

class CorpusPairIdentityService
{
    /**
     * Normalisation canonique utilisée pour déterminer
     * l'identité technique d'une paire linguistique KÉLOU.
     *
     * Le texte original stocké dans le corpus n'est jamais
     * remplacé par cette représentation normalisée.
     */
    public function normalize(string $text): string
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
     * Empreinte canonique SHA-256 d'une paire KÉLOU.
     *
     * Le séparateur NUL évite les ambiguïtés de concaténation
     * entre la source et la cible.
     */
    public function hash(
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

    /**
     * Compare deux paires selon la règle officielle KÉLOU.
     */
    public function samePair(
        string $sourceA,
        string $targetA,
        string $sourceB,
        string $targetB
    ): bool {
        return hash_equals(
            $this->hash(
                $sourceA,
                $targetA
            ),
            $this->hash(
                $sourceB,
                $targetB
            )
        );
    }

    /**
     * Retourne une entrée déjà présente dans le corpus
     * pour la paire donnée.
     *
     * $ignoreId est utilisé lors de la modification d'une
     * entrée existante afin de ne pas se détecter elle-même.
     */
    public function findExisting(
        string $source,
        string $target,
        ?int $ignoreId = null
    ): ?CorpusEntry {
        $hash = $this->hash(
            $source,
            $target
        );

        return CorpusEntry::query()
            ->when(
                $ignoreId !== null,
                fn ($query) =>
                    $query->where('id', '!=', $ignoreId)
            )
            ->where('pair_hash', $hash)
            ->first();
    }

    /**
     * Indique simplement si une paire existe déjà.
     */
    public function exists(
        string $source,
        string $target,
        ?int $ignoreId = null
    ): bool {
        return $this->findExisting(
            $source,
            $target,
            $ignoreId
        ) !== null;
    }
}

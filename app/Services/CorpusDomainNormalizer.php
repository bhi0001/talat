<?php

namespace App\Services;

use Illuminate\Support\Collection;

class CorpusDomainNormalizer
{
    /**
     * Correspondances scientifiques explicitement validées.
     *
     * Les domaines originaux restent inchangés dans SQLite.
     */
    private const DOMAIN_MAP = [
        'sante' => 'Santé',
        'santé' => 'Santé',

        'ecole' => 'École',
        'école' => 'École',

        'education' => 'Éducation',
        'éducation' => 'Éducation',

        'elevage' => 'Élevage',
        'élevage' => 'Élevage',

        'deplacements' => 'Déplacements',
        'déplacements' => 'Déplacements',

        'marche' => 'Marché',
        'marché' => 'Marché',
    ];

    /**
     * Normalise uniquement les domaines explicitement connus.
     */
    public function normalize(?string $domain): string
    {
        if ($domain === null) {
            return 'Non classé';
        }

        $value = trim($domain);

        if ($value === '') {
            return 'Non classé';
        }

        $key = mb_strtolower($value, 'UTF-8');

        if ($key === 'non_classe') {
            return 'Non classé';
        }

        return self::DOMAIN_MAP[$key] ?? $value;
    }

    /**
     * Agrège des lignes contenant domain et total.
     *
     * Cette méthode ne modifie aucune donnée originale.
     */
    public function aggregate(Collection $rows): Collection
    {
        return $rows
            ->groupBy(
                fn ($row) => $this->normalize(
                    data_get($row, 'domain')
                )
            )
            ->map(
                function (Collection $group, string $domain) {
                    return (object) [
                        'domain' => $domain,
                        'total' => $group->sum(
                            fn ($row) => (int) data_get(
                                $row,
                                'total',
                                0
                            )
                        ),
                    ];
                }
            )
            ->sortByDesc('total')
            ->values();
    }
}

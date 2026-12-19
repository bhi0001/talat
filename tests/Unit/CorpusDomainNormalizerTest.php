<?php

namespace Tests\Unit;

use App\Services\CorpusDomainNormalizer;
use PHPUnit\Framework\TestCase;

class CorpusDomainNormalizerTest extends TestCase
{
    private CorpusDomainNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new CorpusDomainNormalizer();
    }

    public function test_six_domain_groups_are_normalized(): void
    {
        $groups = [
            ['sante', 'santé', 'Santé'],
            ['ecole', 'école', 'École'],
            ['education', 'éducation', 'Éducation'],
            ['elevage', 'élevage', 'Élevage'],
            ['deplacements', 'déplacements', 'Déplacements'],
            ['marche', 'marché', 'Marché'],
        ];

        foreach ($groups as [$first, $second, $expected]) {
            $this->assertSame(
                $expected,
                $this->normalizer->normalize($first)
            );

            $this->assertSame(
                $expected,
                $this->normalizer->normalize($second)
            );
        }
    }

    public function test_unknown_domains_are_preserved(): void
    {
        $this->assertSame(
            'agriculture',
            $this->normalizer->normalize('agriculture')
        );

        $this->assertSame(
            'école et apprentissage',
            $this->normalizer->normalize(
                'école et apprentissage'
            )
        );

        $this->assertSame(
            'Éducation',
            $this->normalizer->normalize('education')
        );

        $this->assertNotSame(
            $this->normalizer->normalize('ecole'),
            $this->normalizer->normalize('education')
        );
    }

    public function test_unclassified_domains_are_handled(): void
    {
        $this->assertSame(
            'Non classé',
            $this->normalizer->normalize(null)
        );

        $this->assertSame(
            'Non classé',
            $this->normalizer->normalize('')
        );

        $this->assertSame(
            'Non classé',
            $this->normalizer->normalize('   ')
        );

        $this->assertSame(
            'Non classé',
            $this->normalizer->normalize('non_classe')
        );
    }

    public function test_case_and_surrounding_spaces_are_handled(): void
    {
        $this->assertSame(
            'Santé',
            $this->normalizer->normalize('  SANTE  ')
        );

        $this->assertSame(
            'École',
            $this->normalizer->normalize('ÉCOLE')
        );

        $this->assertSame(
            'Marché',
            $this->normalizer->normalize('MARCHE')
        );
    }

    public function test_aggregation_preserves_totals(): void
    {
        $rows = collect([
            (object) ['domain' => 'sante', 'total' => 404],
            (object) ['domain' => 'santé', 'total' => 400],
            (object) ['domain' => 'ecole', 'total' => 100],
            (object) ['domain' => 'école', 'total' => 440],
            (object) ['domain' => 'agriculture', 'total' => 282],
        ]);

        $before = $rows->sum('total');

        $result = $this->normalizer->aggregate($rows);

        $this->assertCount(3, $result);

        $this->assertSame(
            $before,
            $result->sum('total')
        );

        $this->assertSame(
            804,
            (int) $result->firstWhere('domain', 'Santé')->total
        );

        $this->assertSame(
            540,
            (int) $result->firstWhere('domain', 'École')->total
        );

        $this->assertSame(
            282,
            (int) $result->firstWhere(
                'domain',
                'agriculture'
            )->total
        );
    }

    public function test_aggregation_does_not_modify_original_rows(): void
    {
        $first = (object) [
            'domain' => 'sante',
            'total' => 10,
        ];

        $second = (object) [
            'domain' => 'santé',
            'total' => 20,
        ];

        $rows = collect([$first, $second]);

        $result = $this->normalizer->aggregate($rows);

        $this->assertSame('sante', $first->domain);
        $this->assertSame('santé', $second->domain);

        $this->assertSame(10, $first->total);
        $this->assertSame(20, $second->total);

        $this->assertCount(1, $result);

        $this->assertSame(
            30,
            (int) $result->first()->total
        );
    }
}

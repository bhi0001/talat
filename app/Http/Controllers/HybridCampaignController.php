<?php

namespace App\Http\Controllers;

use App\Models\HybridCampaign;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

class HybridCampaignController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Liste des campagnes hybrides
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $campaigns = HybridCampaign::query()
            ->latest()
            ->paginate(10);

        return view('hybrid-campaigns.index', [
            'campaigns' => $campaigns,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Consultation des résultats d'une campagne hybride
    |--------------------------------------------------------------------------
    */

    public function show(HybridCampaign $campaign): View
    {
        return view('hybrid-campaigns.show', [
            'campaign' => $campaign,
            'results' => $this->orderedResults($campaign),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Résultats classés : Transformer, H1, H2, H3, H4
    |--------------------------------------------------------------------------
    */

    private function orderedResults(HybridCampaign $campaign)
    {
        $order = ['Transformer', 'H1', 'H2', 'H3', 'H4'];

        return $campaign->results()
            ->get()
            ->sortBy(function ($result) use ($order) {
                $position = array_search(
                    $result->configuration,
                    $order,
                    true
                );

                return $position === false
                    ? count($order)
                    : $position;
            })
            ->values();
    }

    /*
    |--------------------------------------------------------------------------
    | Préparation commune des données du rapport scientifique
    |--------------------------------------------------------------------------
    */

    private function prepareReportData(HybridCampaign $campaign): array
    {
        $results = $this->orderedResults($campaign);

        $baseline = $results->firstWhere(
            'configuration',
            'Transformer'
        );

        $bestBleu = $results
            ->sortByDesc('bleu_score')
            ->first();

        $bestChrf = $results
            ->sortByDesc('chrf_score')
            ->first();

        $bestTer = $results
            ->sortBy('ter_score')
            ->first();

        $bestExact = $results
            ->sortByDesc('exact_matches')
            ->first();

        $hybridResults = $results->filter(
            fn ($result) => in_array(
                $result->configuration,
                ['H1', 'H2', 'H3', 'H4'],
                true
            )
        );

        $comparisons = $hybridResults->map(function ($result) use ($baseline) {
            return [
                'configuration' => $result->configuration,

                'bleu_difference' => $baseline
                    ? (float) $result->bleu_score - (float) $baseline->bleu_score
                    : null,

                'chrf_difference' => $baseline
                    ? (float) $result->chrf_score - (float) $baseline->chrf_score
                    : null,

                'ter_difference' => $baseline
                    ? (float) $result->ter_score - (float) $baseline->ter_score
                    : null,

                'exact_difference' => $baseline
                    ? (int) $result->exact_matches - (int) $baseline->exact_matches
                    : null,
            ];
        })->values();

        $protocol = $campaign->protocol_snapshot;

        if (is_string($protocol)) {
            $protocol = json_decode($protocol, true);
        }

        if (!is_array($protocol)) {
            $protocol = [];
        }

        return [
            'campaign' => $campaign,
            'results' => $results,
            'baseline' => $baseline,
            'hybridResults' => $hybridResults,
            'comparisons' => $comparisons,
            'bestBleu' => $bestBleu,
            'bestChrf' => $bestChrf,
            'bestTer' => $bestTer,
            'bestExact' => $bestExact,
            'protocol' => $protocol,
            'sentenceCount' => $protocol['sentence_count'] ?? null,
            'generatedAt' => now(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Rapport scientifique HTML
    |--------------------------------------------------------------------------
    */

    public function report(HybridCampaign $campaign): View
    {
        $data = $this->prepareReportData($campaign);

        return view(
            'hybrid-campaigns.report',
            $data
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Rapport scientifique PDF
    |--------------------------------------------------------------------------
    */

    public function reportPdf(HybridCampaign $campaign): Response
    {
        $data = $this->prepareReportData($campaign);

        $pdf = Pdf::loadView(
            'hybrid-campaigns.report-pdf',
            $data
        )->setPaper('a4', 'portrait');

        $fileName = 'KELOU_Rapport_Hybride_'
            . $campaign->id
            . '_'
            . now()->format('Ymd_His')
            . '.pdf';

        return $pdf->download($fileName);
    }
}
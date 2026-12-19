<?php

namespace App\Http\Controllers;

use App\Models\DatasetVersion;
use App\Models\PreprocessingRun;
use App\Services\PreprocessingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreprocessingController extends Controller
{
    public function index(): View
    {
        $versions = DatasetVersion::query()
            ->latest()
            ->take(20)
            ->get();

        $runs = PreprocessingRun::query()
            ->with('datasetVersion')
            ->latest()
            ->take(20)
            ->get();

        return view(
            'preprocessing.index',
            compact('versions', 'runs')
        );
    }

    public function store(
        Request $request,
        PreprocessingService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'dataset_version_id' => [
                'required',
                'integer',
                'exists:dataset_versions,id',
            ],
            'normalize_spaces' => [
                'nullable',
                'boolean',
            ],
            'lowercase_source' => [
                'nullable',
                'boolean',
            ],
            'lowercase_target' => [
                'nullable',
                'boolean',
            ],
        ]);

        $version = DatasetVersion::findOrFail(
            $validated['dataset_version_id']
        );

        $run = $service->process(
            $version,
            auth()->id(),
            [
                'normalize_spaces' =>
                    $request->boolean('normalize_spaces'),
                'lowercase_source' =>
                    $request->boolean('lowercase_source'),
                'lowercase_target' =>
                    $request->boolean('lowercase_target'),
            ]
        );

        return redirect()
            ->route('preprocessing.show', $run)
            ->with(
                'success',
                'Le prétraitement a été exécuté avec succès.'
            );
    }

    public function show(
        PreprocessingRun $run
    ): View {
        $run->load([
            'datasetVersion',
            'generator',
        ]);

        $stats = [
            'train' => $run->entries()
                ->where('split', 'train')
                ->count(),

            'validation' => $run->entries()
                ->where('split', 'validation')
                ->count(),

            'test' => $run->entries()
                ->where('split', 'test')
                ->count(),

            'clean' => $run->entries()
                ->where('severity', 'clean')
                ->count(),

            'warning' => $run->entries()
                ->where('severity', 'warning')
                ->count(),

            'blocking' => $run->entries()
                ->where('severity', 'blocking')
                ->count(),

            'flagged' => $run->entries()
                ->where('is_flagged', true)
                ->count(),

            'avg_source_words' => round(
                (float) $run->entries()->avg('source_words'),
                2
            ),

            'avg_target_words' => round(
                (float) $run->entries()->avg('target_words'),
                2
            ),
        ];

        $stats['usable'] =
            $stats['clean']
            + $stats['warning'];

        $stats['usable_rate'] =
            $run->processed_entries > 0
                ? round(
                    (
                        $stats['usable']
                        / $run->processed_entries
                    ) * 100,
                    2
                )
                : 0.0;

        $stats['blocking_rate'] =
            $run->processed_entries > 0
                ? round(
                    (
                        $stats['blocking']
                        / $run->processed_entries
                    ) * 100,
                    2
                )
                : 0.0;

        $flaggedEntries = $run->entries()
            ->with('corpusEntry')
            ->whereIn(
                'severity',
                ['warning', 'blocking']
            )
            ->orderByRaw(
                "CASE severity
                    WHEN 'blocking' THEN 0
                    WHEN 'warning' THEN 1
                    ELSE 2
                END"
            )
            ->orderByDesc('source_words')
            ->paginate(25);

        return view(
            'preprocessing.show',
            compact(
                'run',
                'stats',
                'flaggedEntries'
            )
        );
    }
}
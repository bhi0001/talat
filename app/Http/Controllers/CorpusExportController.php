<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CorpusExportController extends Controller
{
    private function filteredQuery(Request $request)
    {
        $query = CorpusEntry::query();

        if ($request->filled('q')) {
            $search = trim($request->string('q')->toString());

            $query->where(function ($subQuery) use ($search) {
                $subQuery
                    ->where('ar_td_latin', 'like', "%{$search}%")
                    ->orWhere('fr', 'like', "%{$search}%")
                    ->orWhere('external_id', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%")
                    ->orWhere('register', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('domain')) {
            $query->where('domain', $request->string('domain')->toString());
        }

        if ($request->filled('register')) {
            $query->where('register', $request->string('register')->toString());
        }

        if ($request->filled('quality_min')) {
            $query->where('quality_score', '>=', (float) $request->quality_min);
        }

        if ($request->filled('quality_max')) {
            $query->where('quality_score', '<=', (float) $request->quality_max);
        }

        return $query->orderBy('id');
    }

    public function csv(Request $request): StreamedResponse
    {
        $filename = 'kelou_corpus_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($request) {

            $handle = fopen('php://output', 'w');

            // BOM UTF-8 pour Excel / LibreOffice.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'id',
                'external_id',
                'idx',
                'ar_td_latin',
                'fr',
                'domain',
                'register',
                'status',
                'quality_score',
                'issues',
                'suggestions',
                'source',
            ], ';');

            $this->filteredQuery($request)
                ->chunk(500, function ($entries) use ($handle) {

                    foreach ($entries as $entry) {
                        fputcsv($handle, [
                            $entry->id,
                            $entry->external_id,
                            $entry->idx,
                            $entry->ar_td_latin,
                            $entry->fr,
                            $entry->domain,
                            $entry->register,
                            $entry->status,
                            $entry->quality_score,
                            $entry->issues,
                            $entry->suggestions,
                            $entry->source,
                        ], ';');
                    }
                });

            fclose($handle);

        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function json(Request $request)
    {
        $entries = $this->filteredQuery($request)
            ->get([
                'id',
                'external_id',
                'idx',
                'ar_td_latin',
                'fr',
                'domain',
                'register',
                'status',
                'quality_score',
                'issues',
                'suggestions',
                'source',
            ]);

        $filename = 'kelou_corpus_' . now()->format('Ymd_His') . '.json';

        return response()->streamDownload(
            function () use ($entries) {
                echo json_encode(
                    $entries,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES
                );
            },
            $filename,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
            ]
        );
    }
}
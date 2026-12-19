<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold text-gray-800">Rapport scientifique — Campagne hybride #{{ $campaign->id }}</h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('hybrid-campaigns.show', $campaign) }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">Retour aux résultats</a>
                <a href="{{ route('hybrid-campaigns.report.pdf', $campaign) }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Télécharger le PDF</a>
            </div>
        </div>
    </x-slot>

    <style>
        .hybrid-report { font-family: ui-sans-serif, system-ui, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.7; }
        .hybrid-report .report-heading { text-align: center; padding-bottom: 24px; border-bottom: 2px solid #1d4ed8; }
        .hybrid-report .eyebrow { color: #1d4ed8; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .hybrid-report h1 { font-size: 28px; font-weight: 800; margin: 8px 0; }
        .hybrid-report .subtitle { font-size: 15px; color: #475569; }
        .hybrid-report section { margin-bottom: 28px; }
        .hybrid-report h2 { font-size: 19px; font-weight: 700; color: #1e40af; margin-bottom: 12px; border-bottom: 1px solid #dbeafe; padding-bottom: 5px; }
        .hybrid-report p { margin: 10px 0; }
        .hybrid-report .muted { color: #64748b; }
        .hybrid-report .small { font-size: 12px; }
        .hybrid-report table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 12px; }
        .hybrid-report th, .hybrid-report td { border: 1px solid #dbe3ed; padding: 8px; text-align: left; vertical-align: top; }
        .hybrid-report .info-table th { background: #eff6ff; width: 19%; }
        .hybrid-report .metrics-table thead th { background: #1e3a8a; color: white; }
        .hybrid-report .metrics-table tbody tr:nth-child(even) { background: #f8fafc; }
        .hybrid-report .baseline { background: #eff6ff; }
        .hybrid-report .notice { background: #fff7ed; border-left: 4px solid #ea580c; padding: 12px; }
        .hybrid-report .break-word { overflow-wrap: anywhere; word-break: break-word; }
        .hybrid-report .code { font-family: ui-monospace, monospace; font-size: 11px; }
        @media print { .hybrid-report { font-size: 12px; } .hybrid-report section { break-inside: avoid; } }
    </style>

    <div class="py-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <article class="hybrid-report rounded-xl bg-white p-6 shadow sm:p-10">
                @include('hybrid-campaigns.report-content')
            </article>
        </div>
    </div>
</x-app-layout>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport scientifique hybride — KÉLOU #{{ $campaign->id }}</title>
    <style>
        @page { margin: 19mm 15mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 9px; line-height: 1.5; }
        .report-heading { text-align: center; padding-bottom: 12px; border-bottom: 2px solid #1d4ed8; }
        .eyebrow { color: #1d4ed8; font-size: 9px; font-weight: bold; text-transform: uppercase; }
        h1 { font-size: 19px; color: #111827; margin: 5px 0; }
        .subtitle { font-size: 10px; color: #475569; }
        section { margin-bottom: 14px; }
        h2 { font-size: 12px; color: #1e40af; border-bottom: 1px solid #dbeafe; padding-bottom: 4px; margin: 12px 0 7px; }
        p { margin: 6px 0; }
        .muted { color: #64748b; }
        .small { font-size: 8px; }
        table { width: 100%; border-collapse: collapse; margin: 7px 0; font-size: 8px; table-layout: fixed; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 4px; text-align: left; vertical-align: top; }
        .info-table th { background: #eff6ff; width: 19%; }
        .metrics-table thead th { background: #1e3a8a; color: #fff; }
        .metrics-table tbody tr:nth-child(even) { background: #f8fafc; }
        .baseline { background: #eff6ff; }
        .notice { background: #fff7ed; border-left: 3px solid #ea580c; padding: 8px; }
        .break-word { overflow-wrap: anywhere; word-wrap: break-word; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 7px; }
        tr { page-break-inside: avoid; }
        h2 { page-break-after: avoid; }
    </style>
</head>
<body>
    @include('hybrid-campaigns.report-content')
</body>
</html>
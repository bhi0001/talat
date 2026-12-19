@php
    $ordered = $results->values();
    $format = static fn ($value, $digits = 4) => $value === null ? '—' : number_format((float) $value, $digits, ',', ' ');
    $integer = static fn ($value) => $value === null ? '—' : number_format((int) $value, 0, ',', ' ');
    $delta = static fn ($value, $digits = 4) => $value === null ? '—' : (($value > 0 ? '+' : '') . number_format((float) $value, $digits, ',', ' '));
    $reference = $baseline;
    $dateValue = static fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y H:i') : '—';
    $protocolInfo = is_array($protocol ?? null) ? $protocol : [];
    $total = $sentenceCount ?? data_get($protocolInfo, 'n_sentences') ?? data_get($protocolInfo, 'total_sentences');
    $metric = static fn ($row, $key) => $row ? data_get($row, $key) : null;
    $hasResults = $ordered->isNotEmpty();
    $split = strtolower((string) $campaign->evaluation_split);
@endphp

<section class="report-heading">
    <div class="eyebrow">KÉLOU · Évaluation scientifique</div>
    <h1>Rapport d'évaluation hybride</h1>
    <p class="subtitle">Comparaison du Transformer de référence et des configurations lexicales H1, H2, H3 et H4</p>
    <p class="muted">Campagne n° {{ $campaign->id }} — {{ $campaign->name }}</p>
</section>

<section>
    <h2>1. Identification de la campagne</h2>
    <table class="info-table">
        <tbody>
            <tr><th>Nom</th><td>{{ $campaign->name }}</td><th>Statut</th><td>{{ $campaign->status }}</td></tr>
            <tr><th>Dataset (ID)</th><td>{{ $campaign->dataset_version_id ?? '—' }}</td><th>Modèle (ID)</th><td>{{ $campaign->translation_model_id ?? '—' }}</td></tr>
            <tr><th>Partition évaluée</th><td>{{ $campaign->evaluation_split ?? '—' }}</td><th>Nombre de phrases</th><td>{{ $integer($total) }}</td></tr>
            <tr><th>Début</th><td>{{ $dateValue($campaign->started_at) }}</td><th>Fin</th><td>{{ $dateValue($campaign->completed_at) }}</td></tr>
            <tr><th>Rapport généré</th><td colspan="3">{{ $dateValue($generatedAt) }}</td></tr>
        </tbody>
    </table>
    @if($campaign->description)
        <p><strong>Description :</strong> {{ $campaign->description }}</p>
    @endif
</section>

<section>
    <h2>2. Protocole et traçabilité</h2>
    <table class="info-table">
        <tbody>
            <tr><th>Décodage</th><td>{{ $campaign->decoding ?? '—' }}</td><th>Beam size</th><td>{{ $campaign->beam_size ?? '—' }}</td></tr>
            <tr><th>Longueur maximale</th><td>{{ $campaign->max_length ?? '—' }}</td><th>Répertoire des lexiques</th><td class="break-word">{{ $campaign->lexicon_directory ?? '—' }}</td></tr>
            <tr><th>Empreinte du checkpoint (SHA-256)</th><td colspan="3" class="break-word code">{{ $campaign->checkpoint_sha256 ?? '—' }}</td></tr>
            <tr><th>Empreinte du CSV (SHA-256)</th><td colspan="3" class="break-word code">{{ $campaign->evaluation_csv_sha256 ?? '—' }}</td></tr>
        </tbody>
    </table>
    <p class="muted small">Les empreintes sont des identifiants de traçabilité. Le rapport reprend les données persistées par la campagne et ne relance aucune évaluation.</p>
    @if($split !== 'test')
        <p class="notice"><strong>Portée des résultats :</strong> la partition « {{ $campaign->evaluation_split ?? 'non précisée' }} » n'est pas présentée ici comme un jeu de test indépendant. Les conclusions concernent uniquement cette partition.</p>
    @endif
</section>

<section>
    <h2>3. Résultats comparatifs</h2>
    @if($hasResults)
        <table class="metrics-table">
            <thead><tr><th>Configuration</th><th>BLEU ↑</th><th>chrF ↑</th><th>TER ↓</th><th>Exactes</th><th>Exactes (%)</th><th>Couverture (%)</th></tr></thead>
            <tbody>
                @foreach($ordered as $row)
                    <tr class="{{ $row->configuration === 'Transformer' ? 'baseline' : '' }}">
                        <td><strong>{{ $row->configuration }}</strong></td>
                        <td>{{ $format($row->bleu_score) }}</td>
                        <td>{{ $format($row->chrf_score) }}</td>
                        <td>{{ $format($row->ter_score) }}</td>
                        <td>{{ $integer($row->exact_matches) }}</td>
                        <td>{{ $format($row->exact_match_percent, 2) }}</td>
                        <td>{{ $format($row->coverage_percent, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted small">↑ : valeur plus élevée souhaitable ; ↓ : valeur plus faible souhaitable. « — » : information absente ou non applicable.</p>
    @else
        <p>Aucun résultat enregistré pour cette campagne.</p>
    @endif
</section>

@if($reference && $hybridResults->isNotEmpty())
<section>
    <h2>4. Écarts par rapport au Transformer</h2>
    <table class="metrics-table">
        <thead><tr><th>Configuration</th><th>Δ BLEU</th><th>Δ chrF</th><th>Δ TER</th><th>Δ exactes</th></tr></thead>
        <tbody>
            @foreach($comparisons as $row)
                <tr>
                    <td><strong>{{ $row['configuration'] }}</strong></td>
                    <td>{{ $delta($row['bleu_difference']) }}</td>
                    <td>{{ $delta($row['chrf_difference']) }}</td>
                    <td>{{ $delta($row['ter_difference']) }}</td>
                    <td>{{ $delta($row['exact_difference'], 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="muted small">Les écarts sont calculés « configuration hybride − Transformer ». Pour TER, un écart négatif représente une amélioration.</p>
</section>
@endif

<section>
    <h2>5. Utilisation des lexiques et mécanisme de repli</h2>
    @if($hybridResults->isNotEmpty())
        <table class="metrics-table">
            <thead><tr><th>Configuration</th><th>Entrées lexique</th><th>Phrases appariées</th><th>Replis Transformer</th><th>Couverture (%)</th></tr></thead>
            <tbody>
                @foreach($hybridResults as $row)
                    <tr><td><strong>{{ $row->configuration }}</strong></td><td>{{ $integer($row->lexicon_entries) }}</td><td>{{ $integer($row->matched_sentences) }}</td><td>{{ $integer($row->fallback_sentences) }}</td><td>{{ $format($row->coverage_percent, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>Aucun résultat hybride disponible.</p>
    @endif
    <p class="muted small">La couverture lexicale et les nombres de replis sont repris tels qu'enregistrés lors de l'évaluation. Leur définition exacte dépend du protocole d'appariement employé.</p>
</section>

<section>
    <h2>6. Lecture scientifique des résultats</h2>
    @if($hasResults)
        @php
            $bestBleuValue = $ordered->filter(fn ($r) => $r->bleu_score !== null)->sortByDesc('bleu_score')->first();
            $bestChrfValue = $ordered->filter(fn ($r) => $r->chrf_score !== null)->sortByDesc('chrf_score')->first();
            $bestTerValue = $ordered->filter(fn ($r) => $r->ter_score !== null)->sortBy('ter_score')->first();
            $bestExactValue = $ordered->filter(fn ($r) => $r->exact_matches !== null)->sortByDesc('exact_matches')->first();
        @endphp
        <p>La meilleure valeur BLEU observée est <strong>{{ $format($bestBleuValue?->bleu_score) }}</strong> ({{ $bestBleuValue?->configuration ?? '—' }}). La meilleure valeur chrF est <strong>{{ $format($bestChrfValue?->chrf_score) }}</strong> ({{ $bestChrfValue?->configuration ?? '—' }}).</p>
        <p>La valeur TER la plus faible est <strong>{{ $format($bestTerValue?->ter_score) }}</strong> ({{ $bestTerValue?->configuration ?? '—' }}). Le nombre maximal de correspondances exactes est <strong>{{ $integer($bestExactValue?->exact_matches) }}</strong> ({{ $bestExactValue?->configuration ?? '—' }}).</p>
        <p>Ces indicateurs peuvent désigner des configurations différentes : aucune configuration ne doit être déclarée globalement supérieure sur la seule base d'une métrique.</p>
    @else
        <p>Les résultats sont insuffisants pour une analyse comparative.</p>
    @endif
</section>

<section>
    <h2>7. Limites et perspectives</h2>
    <p>Les résultats sont descriptifs et ne constituent pas, à eux seuls, une démonstration de significativité statistique. Une analyse par phrase, des intervalles de confiance ou un test de significativité apparié seraient nécessaires pour étayer des conclusions plus fortes.</p>
    <p>Il convient également de vérifier la séparation des partitions et d'effectuer, après sélection des configurations, une évaluation finale sur un jeu de test indépendant non utilisé pour le réglage des variantes hybrides.</p>
</section>

<section>
    <h2>8. Conclusion</h2>
    <p>Cette campagne documente une comparaison reproductible entre le Transformer de référence et quatre stratégies hybrides fondées sur des ressources lexicales. Les résultats permettent d'identifier les compromis entre qualité de traduction, correspondances exactes et couverture lexicale, dans les limites du protocole et de la partition évaluée.</p>
    @if($campaign->error_message)
        <p class="notice"><strong>Message d'exécution enregistré :</strong> {{ $campaign->error_message }}</p>
    @endif
</section>
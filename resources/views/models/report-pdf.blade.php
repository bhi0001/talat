<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport scientifique hybride KÉLOU — {{ $model->name }}</title>

    <style>
        @page { margin: 26px 30px; }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #1f2937;
            line-height: 1.45;
        }

        h1 {
            font-size: 21px;
            margin: 0 0 4px;
        }

        .muted { color: #6b7280; }
        .small { font-size: 8px; }
        .center { text-align: center; }
        .right { text-align: right; }
        .section {
            margin-top: 14px;
            page-break-inside: auto;
        }

        .section-title {
            page-break-after: avoid;
        }

        .box,
        .ok,
        .info,
        .warning {
            page-break-inside: avoid;
        }

        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        .page-break {
            page-break-before: always;
        }

        .definitions-section {
            page-break-before: auto;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }

        .box {
            border: 1px solid #d1d5db;
            padding: 8px;
            margin: 6px 0;
        }

        .ok {
            border: 1px solid #86efac;
            background: #f0fdf4;
            padding: 8px;
            margin: 6px 0;
        }

        .info {
            border: 1px solid #93c5fd;
            background: #eff6ff;
            padding: 8px;
            margin: 6px 0;
        }

        .warning {
            border: 1px solid #f59e0b;
            background: #fffbeb;
            padding: 8px;
            margin: 6px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 8.5px;
        }

        th, td {
            border: 1px solid #d1d5db;
            padding: 5px;
            vertical-align: top;
        }

        th {
            background: #f3f4f6;
            font-weight: bold;
        }

        .hash {
            font-size: 7px;
            word-break: break-all;
        }

        .path {
            font-size: 7px;
            word-break: break-all;
        }

        .flow td {
            text-align: center;
            vertical-align: middle;
        }
    </style>
</head>
<body>

@php
    $archName = match ($model->architecture) {
        'seq2seq_lstm' => 'Seq2Seq LSTM',
        'seq2seq_attention' => 'Seq2Seq + Attention',
        'transformer' => 'Transformer',
        'mbart' => 'mBART',
        'nllb' => 'NLLB',
        default => $model->architecture,
    };

    $durationSeconds = (int) ($model->training_duration_seconds ?? 0);

    $durationText = $model->training_duration_seconds !== null
        ? sprintf(
            '%02d:%02d:%02d',
            intdiv($durationSeconds, 3600),
            intdiv($durationSeconds % 3600, 60),
            $durationSeconds % 60
        )
        : '—';

    $gap = (
        $model->training_loss !== null
        && $model->validation_loss !== null
    )
        ? (float) $model->validation_loss
            - (float) $model->training_loss
        : null;
@endphp

<h1>Rapport scientifique KÉLOU — Architecture hybride</h1>

<div class="muted">
    Modèle neuronal de repli :
    <strong>{{ $model->name }}</strong>
    @if($model->version)
        — {{ $model->version }}
    @endif
</div>

<div class="muted">
    Généré le {{ $generatedAt->format('d/m/Y H:i') }}
</div>


{{-- ================================================================
     1. IDENTIFICATION
================================================================ --}}

<div class="section">

    <div class="section-title">
        1. Identification du modèle et du système
    </div>

    <table>
        <tr>
            <th>Nom du modèle</th>
            <td>{{ $model->name }}</td>
            <th>ID</th>
            <td>{{ $model->id }}</td>
        </tr>

        <tr>
            <th>Architecture entraînée</th>
            <td>{{ $archName }}</td>
            <th>Architecture d'inférence</th>
            <td>{{ $hybridArchitecture['name'] ?? 'KÉLOU Hybrid' }}</td>
        </tr>

        <tr>
            <th>Framework</th>
            <td>{{ $model->framework ?? '—' }}</td>
            <th>Statut</th>
            <td>{{ ucfirst($model->status) }}</td>
        </tr>

        <tr>
            <th>Langue source</th>
            <td>{{ $model->source_language }}</td>
            <th>Langue cible</th>
            <td>{{ $model->target_language }}</td>
        </tr>

        <tr>
            <th>Modèle actif</th>
            <td>{{ $model->is_active ? 'Oui' : 'Non' }}</td>
            <th>Créateur</th>
            <td>{{ $model->creator?->name ?? '—' }}</td>
        </tr>
    </table>

    <div class="info">
        <strong>Distinction méthodologique :</strong>
        le Transformer est le composant neuronal entraîné. Le système final
        d'inférence KÉLOU est hybride : il peut produire une traduction à partir
        du lexique haute confiance sans exécuter le Transformer, ou utiliser le
        Transformer lorsqu'une entrée n'est pas couverte lexicalement.
    </div>

</div>


{{-- ================================================================
     2. DATASET
================================================================ --}}

<div class="section">

    <div class="section-title">
        2. Dataset et répartition expérimentale
    </div>

    <table>
        <tr>
            <th>Version</th>
            <td>{{ $datasetSummary['name'] ?? '—' }}</td>
            <th>ID dataset</th>
            <td>{{ $datasetSummary['id'] ?? '—' }}</td>
        </tr>

        <tr>
            <th>Total</th>
            <td>{{ number_format((int) ($datasetSummary['total_entries'] ?? 0), 0, ',', ' ') }}</td>
            <th>Seed</th>
            <td>{{ $datasetSummary['seed'] ?? '—' }}</td>
        </tr>

        <tr>
            <th>Train</th>
            <td>
                {{ number_format((int) ($datasetSummary['train_count'] ?? 0), 0, ',', ' ') }}
                @if(($datasetSummary['train_ratio'] ?? null) !== null)
                    — {{ number_format((float) $datasetSummary['train_ratio'] * 100, 2, ',', ' ') }} %
                @endif
            </td>

            <th>Validation</th>
            <td>
                {{ number_format((int) ($datasetSummary['validation_count'] ?? 0), 0, ',', ' ') }}
                @if(($datasetSummary['validation_ratio'] ?? null) !== null)
                    — {{ number_format((float) $datasetSummary['validation_ratio'] * 100, 2, ',', ' ') }} %
                @endif
            </td>
        </tr>

        <tr>
            <th>Test</th>
            <td>
                {{ number_format((int) ($datasetSummary['test_count'] ?? 0), 0, ',', ' ') }}
                @if(($datasetSummary['test_ratio'] ?? null) !== null)
                    — {{ number_format((float) $datasetSummary['test_ratio'] * 100, 2, ',', ' ') }} %
                @endif
            </td>
            <th>Généré le</th>
            <td>{{ $datasetSummary['generated_at']?->format('d/m/Y H:i:s') ?? '—' }}</td>
        </tr>
    </table>

    @if($datasetSummary['corpus_hash'] ?? null)
        <p class="hash">
            <strong>Empreinte SHA-256 du corpus :</strong>
            {{ $datasetSummary['corpus_hash'] }}
        </p>
    @endif

    @if($splitAudit['available'] ?? false)
        <div class="{{ ($splitAudit['group_aware'] ?? false) ? 'ok' : 'warning' }}">
            <strong>Audit Group-Aware :</strong>
            {{ number_format((int) $splitAudit['unique_source_groups'], 0, ',', ' ') }}
            groupes de sources normalisées ;
            {{ number_format((int) $splitAudit['leaking_source_groups'], 0, ',', ' ') }}
            fuite(s) entre Train, Validation et Test.
            @if($splitAudit['group_aware'])
                La séparation est conforme au principe group-aware.
            @else
                La séparation doit être examinée avant toute interprétation scientifique définitive.
            @endif
        </div>
    @endif

</div>


{{-- ================================================================
     3. ARCHITECTURE HYBRIDE
================================================================ --}}

<div class="section">

    <div class="section-title">
        3. Architecture hybride KÉLOU
    </div>

    <table class="flow">
        <tr>
            <th colspan="3">Entrée en arabe tchadien romanisé</th>
        </tr>
        <tr>
            <td colspan="3">Normalisation et analyse de l'entrée</td>
        </tr>
        <tr>
            <th>Condition</th>
            <th>Route lexicale</th>
            <th>Route neuronale</th>
        </tr>
        <tr>
            <td>Décision automatique</td>
            <td>Mot isolé couvert par le lexique haute confiance</td>
            <td>Phrase, entrée complexe ou mot non couvert</td>
        </tr>
        <tr>
            <td>Moteur</td>
            <td><strong>Lexique KÉLOU</strong></td>
            <td><strong>{{ $model->name }}</strong></td>
        </tr>
        <tr>
            <td>Traitement</td>
            <td>Traduction directe</td>
            <td>SentencePiece → Transformer → décodage</td>
        </tr>
        <tr>
            <th colspan="3">Traduction française</th>
        </tr>
    </table>

    <div class="box">
        <strong>Composant d'apprentissage :</strong>
        {{ $hybridArchitecture['learning_component'] ?? 'Transformer + SentencePiece' }}
        <br>
        <strong>Composant d'inférence :</strong>
        {{ $hybridArchitecture['inference_component'] ?? 'Lexique haute confiance + Transformer' }}
        <br>
        <strong>Règle lexicale :</strong>
        {{ $hybridArchitecture['lexicon_rule'] ?? '—' }}
        <br>
        <strong>Règle Transformer :</strong>
        {{ $hybridArchitecture['transformer_rule'] ?? '—' }}
    </div>

</div>


{{-- ================================================================
     4. LEXIQUE
================================================================ --}}

<div class="section">

    <div class="section-title">
        4. Lexique KÉLOU — statistiques dynamiques
    </div>

    @if($lexiconSummary['available'] ?? false)

        <table>
            <tr>
                <th>Sources lexicales uniques</th>
                <th>Non ambiguës</th>
                <th>Ambiguës</th>
                <th>Haute confiance</th>
                <th>Révision manuelle</th>
            </tr>
            <tr class="center">
                <td>{{ number_format((int) $lexiconSummary['unique_sources'], 0, ',', ' ') }}</td>
                <td>{{ number_format((int) $lexiconSummary['unambiguous_count'], 0, ',', ' ') }}</td>
                <td>
                    {{ number_format((int) $lexiconSummary['ambiguous_count'], 0, ',', ' ') }}
                    <br>
                    {{ number_format((float) $lexiconSummary['ambiguous_pct'], 2, ',', ' ') }} %
                </td>
                <td>
                    {{ number_format((int) $lexiconSummary['high_confidence_count'], 0, ',', ' ') }}
                    <br>
                    {{ number_format((float) $lexiconSummary['high_confidence_pct'], 2, ',', ' ') }} % des non ambiguës
                </td>
                <td>
                    {{ number_format((int) $lexiconSummary['manual_review_count'], 0, ',', ' ') }}
                    <br>
                    {{ number_format((float) $lexiconSummary['manual_review_pct'], 2, ',', ' ') }} % des non ambiguës
                </td>
            </tr>
        </table>

        <table>
            <tr>
                <th>Qualité moyenne — haute confiance</th>
                <th>Occurrences représentées</th>
                <th>Entrées avec occurrences multiples</th>
                <th>Snapshot lexical</th>
            </tr>
            <tr class="center">
                <td>
                    {{ ($lexiconSummary['avg_quality_high_confidence'] ?? null) !== null
                        ? number_format((float) $lexiconSummary['avg_quality_high_confidence'], 2, ',', ' ')
                        : '—' }}
                </td>
                <td>{{ number_format((int) $lexiconSummary['total_occurrences_high_confidence'], 0, ',', ' ') }}</td>
                <td>{{ number_format((int) $lexiconSummary['multiple_occurrence_entries'], 0, ',', ' ') }}</td>
                <td>{{ $lexiconSummary['snapshot_at'] ?? '—' }}</td>
            </tr>
        </table>

        @if(! empty($lexiconSummary['ambiguity_distribution']))
            <table>
                <tr>
                    <th colspan="4">Distribution des entrées ambiguës selon le nombre de traductions</th>
                </tr>
                <tr>
                    <th>2 sens</th>
                    <th>3 sens</th>
                    <th>4 sens ou plus</th>
                    <th>Total ambigu</th>
                </tr>
                <tr class="center">
                    <td>{{ $lexiconSummary['ambiguity_distribution']['2'] ?? 0 }}</td>
                    <td>{{ $lexiconSummary['ambiguity_distribution']['3'] ?? 0 }}</td>
                    <td>{{ $lexiconSummary['ambiguity_distribution']['4_plus'] ?? 0 }}</td>
                    <td>{{ $lexiconSummary['ambiguous_count'] }}</td>
                </tr>
            </table>
        @endif

        @if(! empty($lexiconSummary['domains']) || ! empty($lexiconSummary['registers']))
            <table>
                <tr>
                    <th>Principaux domaines du lexique haute confiance</th>
                    <th>Principaux registres</th>
                </tr>
                <tr>
                    <td>
                        @forelse($lexiconSummary['domains'] as $label => $count)
                            {{ $label }} : {{ $count }}<br>
                        @empty
                            —
                        @endforelse
                    </td>
                    <td>
                        @forelse($lexiconSummary['registers'] as $label => $count)
                            {{ $label }} : {{ $count }}<br>
                        @empty
                            —
                        @endforelse
                    </td>
                </tr>
            </table>
        @endif

        <p class="path">
            <strong>Lexique haute confiance :</strong>
            {{ $lexiconSummary['paths']['high_confidence'] ?? '—' }}
        </p>

        <div class="info">
            Les statistiques lexicales sont calculées au moment de la génération
            du rapport à partir des fichiers CSV présents dans
            <strong>training/output/kelou_lexicon</strong>. Elles peuvent donc
            évoluer lorsque le corpus et le lexique sont reconstruits.
        </div>

    @else

        <div class="warning">
            Les fichiers du lexique KÉLOU n'ont pas été trouvés ou ne contiennent
            aucune entrée haute confiance. La partie Transformer du rapport reste valide.
        </div>

    @endif

</div>


{{-- ================================================================
     5. HYPERPARAMÈTRES
================================================================ --}}

<div class="section">

    <div class="section-title">
        5. Transformer — hyperparamètres et tokenisation
    </div>

    <table>
        <tr>
            <th>Epochs</th>
            <th>Batch</th>
            <th>Learning rate</th>
            <th>Embedding</th>
            <th>Hidden</th>
            <th>Couches</th>
            <th>Têtes</th>
            <th>Dropout</th>
            <th>Seed</th>
        </tr>
        <tr class="center">
            <td>{{ $model->epochs ?? '—' }}</td>
            <td>{{ $model->batch_size ?? '—' }}</td>
            <td>{{ $model->learning_rate ?? '—' }}</td>
            <td>{{ $model->embedding_dim ?? '—' }}</td>
            <td>{{ $model->hidden_dim ?? '—' }}</td>
            <td>{{ $model->num_layers ?? '—' }}</td>
            <td>{{ $model->num_heads ?? '—' }}</td>
            <td>{{ $model->dropout ?? '—' }}</td>
            <td>{{ $model->seed ?? '—' }}</td>
        </tr>
    </table>

    <table>
        <tr>
            <th>Tokenizer</th>
            <th>Vocabulaire source</th>
            <th>Vocabulaire cible</th>
            <th>Longueur maximale</th>
            <th>Paramètres entraînables</th>
        </tr>
        <tr class="center">
            <td>{{ $snapshot['tokenizer'] ?? '—' }}</td>
            <td>{{ $snapshot['source_vocab_size'] ?? '—' }}</td>
            <td>{{ $snapshot['target_vocab_size'] ?? '—' }}</td>
            <td>{{ $snapshot['max_translation_length'] ?? '—' }}</td>
            <td>{{ $totalParameters !== null ? number_format((int) $totalParameters, 0, ',', ' ') : '—' }}</td>
        </tr>
    </table>

</div>


{{-- ================================================================
     6. RÉSULTATS TRANSFORMER
================================================================ --}}

<div class="section">

    <div class="section-title">
        6. Résultats expérimentaux du Transformer
    </div>

    <div class="warning">
        <strong>Portée des métriques :</strong>
        BLEU, chrF et TER ci-dessous caractérisent le modèle neuronal évalué
        sur son protocole expérimental. Ils ne doivent pas être présentés comme
        les performances globales du système hybride tant qu'une évaluation
        dédiée du moteur hybride n'a pas été réalisée.
    </div>

    <p class="muted">
        BLEU ↑ et chrF ↑ : plus élevé est préférable.
        TER ↓ et pertes ↓ : plus faible est préférable.
    </p>

    <table>
        <tr>
            <th>BLEU ↑</th>
            <th>chrF ↑</th>
            <th>TER ↓</th>
            <th>Training Loss ↓</th>
            <th>Validation Loss ↓</th>
            <th>Durée entraînement</th>
        </tr>
        <tr class="center">
            <td>{{ $model->bleu_score !== null ? number_format((float) $model->bleu_score, 4, ',', ' ') : '—' }}</td>
            <td>{{ $model->chrf_score !== null ? number_format((float) $model->chrf_score, 4, ',', ' ') : '—' }}</td>
            <td>{{ $model->ter_score !== null ? number_format((float) $model->ter_score, 4, ',', ' ') : '—' }}</td>
            <td>{{ $model->training_loss !== null ? number_format((float) $model->training_loss, 6, ',', ' ') : '—' }}</td>
            <td>{{ $model->validation_loss !== null ? number_format((float) $model->validation_loss, 6, ',', ' ') : '—' }}</td>
            <td>{{ $durationText }}</td>
        </tr>
    </table>

    @if($gap !== null && $gap > 1)
        <div class="warning">
            <strong>Écart de généralisation :</strong>
            la validation loss dépasse la training loss de
            {{ number_format($gap, 4, ',', ' ') }}.
            Ce signal doit être interprété avec les métriques et l'analyse qualitative.
        </div>
    @endif

</div>


{{-- ================================================================
     7. ANALYSE DIAGNOSTIQUE
================================================================ --}}

@if($evaluationSummary['available'] ?? false)

    <div class="section">

        <div class="section-title">
            7. Analyse diagnostique par longueur de source
        </div>

        <p class="muted">
            Cette section est calculée à partir du fichier d'évaluation complet
            du modèle. Les valeurs BLEU, chrF et TER sont des moyennes
            phrase-à-phrase dans chaque classe de longueur ; elles ne remplacent
            pas les métriques corpus de la section précédente.
        </p>

        <table>
            <tr>
                <th>Longueur</th>
                <th>N</th>
                <th>Part du test</th>
                <th>BLEU moy.</th>
                <th>chrF moy.</th>
                <th>TER moy.</th>
                <th>Excellent</th>
                <th>Faible</th>
            </tr>

            @foreach($evaluationSummary['length_groups'] as $group)
                <tr class="center">
                    <td>{{ $group['label'] }}</td>
                    <td>{{ $group['count'] }}</td>
                    <td>{{ number_format((float) $group['pct'], 2, ',', ' ') }} %</td>
                    <td>{{ $group['bleu_mean'] !== null ? number_format((float) $group['bleu_mean'], 4, ',', ' ') : '—' }}</td>
                    <td>{{ $group['chrf_mean'] !== null ? number_format((float) $group['chrf_mean'], 4, ',', ' ') : '—' }}</td>
                    <td>{{ $group['ter_mean'] !== null ? number_format((float) $group['ter_mean'], 4, ',', ' ') : '—' }}</td>
                    <td>
                        {{ $group['excellent'] }}
                        ({{ number_format((float) $group['excellent_pct'], 2, ',', ' ') }} %)
                    </td>
                    <td>
                        {{ $group['weak'] }}
                        ({{ number_format((float) $group['weak_pct'], 2, ',', ' ') }} %)
                    </td>
                </tr>
            @endforeach
        </table>

        <p class="path">
            <strong>Fichier d'évaluation :</strong>
            {{ $evaluationSummary['path'] }}
        </p>

    </div>

@endif


{{-- ================================================================
     8. UTILISATION HYBRIDE
================================================================ --}}

<div class="section">

    <div class="section-title">
        8. Utilisation observée du moteur hybride
    </div>

    @if($hybridUsage['available'] ?? false)

        <table>
            <tr>
                <th>Traductions enregistrées</th>
                <th>Route lexicale</th>
                <th>Route Transformer</th>
                <th>Autres / anciens formats</th>
            </tr>
            <tr class="center">
                <td>{{ $hybridUsage['total'] }}</td>
                <td>
                    {{ $hybridUsage['lexicon'] }}
                    — {{ number_format((float) $hybridUsage['lexicon_pct'], 2, ',', ' ') }} %
                </td>
                <td>
                    {{ $hybridUsage['transformer'] }}
                    — {{ number_format((float) $hybridUsage['transformer_pct'], 2, ',', ' ') }} %
                </td>
                <td>{{ $hybridUsage['other'] }}</td>
            </tr>
        </table>

        <div class="info">
            Ces valeurs décrivent l'utilisation enregistrée dans l'application ;
            elles ne constituent pas à elles seules une évaluation de qualité.
        </div>

    @else

        <div class="box">
            Aucun historique hybride exploitable n'est encore associé à ce modèle.
        </div>

    @endif

</div>


{{-- ================================================================
     9. INTERPRÉTATION
================================================================ --}}

<div class="section">

    <div class="section-title">
        9. Interprétation scientifique
    </div>

    @forelse($interpretation as $line)
        <div class="box">
            {{ $line }}
        </div>
    @empty
        <div class="box">
            Aucune interprétation automatique disponible.
        </div>
    @endforelse

    <div class="info">
        <strong>Justification de l'hybridation :</strong>
        le lexique apporte une réponse déterministe pour des entrées lexicales
        validées, tandis que le Transformer conserve la capacité de traiter des
        séquences multi-mots et des entrées non couvertes. Les deux composantes
        doivent être évaluées séparément puis conjointement pour toute conclusion
        scientifique définitive sur le système KÉLOU Hybrid.
    </div>

</div>


{{-- ================================================================
     10. REPRODUCTIBILITÉ
================================================================ --}}

<div class="section">

    <div class="section-title">
        10. Reproductibilité et artefacts
    </div>

    <table>
        <tr>
            <th>Entraîné le</th>
            <td>{{ $model->trained_at?->format('d/m/Y H:i:s') ?? '—' }}</td>
        </tr>
        <tr>
            <th>Checkpoint</th>
            <td class="path">{{ $model->model_path ?? '—' }}</td>
        </tr>
        <tr>
            <th>Tokenizer path</th>
            <td class="path">{{ $model->tokenizer_path ?? '—' }}</td>
        </tr>
        <tr>
            <th>Config path</th>
            <td class="path">{{ $model->config_path ?? '—' }}</td>
        </tr>
        <tr>
            <th>Lexique haute confiance</th>
            <td class="path">{{ $lexiconSummary['paths']['high_confidence'] ?? '—' }}</td>
        </tr>
        <tr>
            <th>Seed modèle</th>
            <td>{{ $model->seed ?? '—' }}</td>
        </tr>
        <tr>
            <th>Hash corpus</th>
            <td class="hash">{{ $datasetSummary['corpus_hash'] ?? '—' }}</td>
        </tr>
    </table>

</div>


{{-- ================================================================
     11. LIMITES
================================================================ --}}

<div class="section">

    <div class="section-title">
        11. Limites et portée du rapport
    </div>

    <div class="warning">
        <strong>1.</strong>
        Les métriques enregistrées avec le modèle caractérisent le Transformer,
        sauf lorsqu'une campagne d'évaluation hybride spécifique est explicitement
        disponible.
    </div>

    <div class="warning">
        <strong>2.</strong>
        Les statistiques du lexique sont un snapshot de l'état des CSV au moment
        de la génération de ce PDF. Une reconstruction ultérieure du lexique peut
        modifier ces valeurs sans modifier le checkpoint neuronal historique.
    </div>

    <div class="warning">
        <strong>3.</strong>
        Une entrée lexicale ambiguë n'est pas automatiquement considérée comme
        haute confiance. La désambiguïsation contextuelle constitue une piste
        d'amélioration pour les versions futures de KÉLOU.
    </div>

</div>


{{-- ================================================================
     12. DÉFINITIONS
================================================================ --}}

<div class="section definitions-section">

    <div class="section-title">
        12. Définitions
    </div>

    <table>
        <tr>
            <th style="width:22%">Terme</th>
            <th>Définition</th>
        </tr>

        @foreach($definitions as $item)
            <tr>
                <td><strong>{{ $item['term'] }}</strong></td>
                <td>{{ $item['definition'] }}</td>
            </tr>
        @endforeach
    </table>

</div>

</body>
</html>
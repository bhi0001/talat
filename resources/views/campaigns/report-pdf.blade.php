<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport scientifique KÉLOU</title>

    <style>
        @page {
            margin: 28px 32px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #1f2937;
            line-height: 1.45;
        }

        h1 {
            font-size: 22px;
            margin: 0 0 5px;
        }

        h2 {
            font-size: 14px;
            margin: 0 0 8px;
        }

        .muted {
            color: #6b7280;
        }

        .section {
            margin-top: 17px;
            page-break-inside: auto;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }

        .box {
            border: 1px solid #d1d5db;
            padding: 9px;
            margin: 6px 0;
            border-radius: 4px;
        }

        .warning {
            border: 1px solid #d97706;
            background: #fffbeb;
            padding: 9px;
            margin-top: 7px;
        }

        .ok {
            border: 1px solid #86efac;
            background: #f0fdf4;
            padding: 9px;
            margin-top: 7px;
        }

        .info {
            border: 1px solid #a5b4fc;
            background: #eef2ff;
            padding: 9px;
            margin-top: 7px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 7px;
            font-size: 8px;
        }

        th,
        td {
            border: 1px solid #d1d5db;
            padding: 4px;
            vertical-align: top;
        }

        th {
            background: #f3f4f6;
            font-weight: bold;
        }

        .center {
            text-align: center;
        }

        .small {
            font-size: 7.5px;
        }

        .tiny {
            font-size: 6.8px;
        }

        .hash {
            font-size: 7px;
            word-break: break-all;
        }

        .page-break {
            page-break-before: always;
        }

        .no-break {
            page-break-inside: avoid;
        }

        ul {
            padding-left: 18px;
        }
    </style>
</head>

<body>
@php
    $archName = fn ($a) => match ($a) {
        'seq2seq_lstm' => 'Seq2Seq LSTM',
        'seq2seq_attention' => 'Seq2Seq + Attention',
        'transformer' => 'Transformer',
        default => $a,
    };

    $protocolComplete = (bool) ($scientificProtocol['metadata_complete'] ?? false);

    $formatProtocolValue = function ($value) {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
        }

        return (string) $value;
    };
@endphp

<h1>Rapport scientifique KÉLOU</h1>
<div class="muted">
    Campagne : <strong>{{ $campaign->name }}</strong>
</div>
<div class="muted">
    Généré le {{ ($generatedAt ?? $report['generated_at'])->format('d/m/Y H:i') }}
</div>

<div class="section">
    <div class="section-title">1. Identification de l'expérience</div>

    <table>
        <tr>
            <th>Campagne</th>
            <td>{{ $campaign->name }}</td>
            <th>Statut</th>
            <td>{{ ucfirst($campaign->status) }}</td>
        </tr>
        <tr>
            <th>Dataset</th>
            <td>{{ $datasetSummary['name'] ?? '—' }}</td>
            <th>Modèles terminés</th>
            <td>{{ $report['completed_models'] }}</td>
        </tr>
    </table>

    @if($isTechnicalCampaign)
        <div class="warning">
            <strong>Campagne technique :</strong>
            validation du pipeline KÉLOU. Les métriques de cette campagne
            ne constituent pas des résultats scientifiques définitifs.
        </div>
    @endif

    <div class="{{ $homogeneous ? 'ok' : 'warning' }}">
        <strong>
            {{ $homogeneous ? 'Protocole expérimental homogène.' : 'Protocole non totalement homogène ou insuffisamment documenté.' }}
        </strong>

        {{ $homogeneous
            ? 'Les paramètres scientifiques communs requis sont présents et identiques entre les architectures.'
            : 'Certaines conditions diffèrent entre les modèles ou des métadonnées nécessaires manquent ; la comparaison doit être interprétée avec prudence.' }}
    </div>
</div>

<div class="section">
    <div class="section-title">2. Définitions des termes et métriques</div>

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

<div class="section">
    <div class="section-title">3. Dataset et répartition expérimentale</div>

    <table>
        <tr>
            <th>Total</th>
            <th>Train</th>
            <th>Validation</th>
            <th>Test</th>
            <th>Seed</th>
        </tr>

        <tr class="center">
            <td>{{ number_format($datasetSummary['total_entries'], 0, ',', ' ') }}</td>
            <td>
                {{ number_format($datasetSummary['train_count'], 0, ',', ' ') }}<br>
                {{ $datasetSummary['train_ratio'] !== null ? number_format($datasetSummary['train_ratio'] * 100, 2, ',', ' ') . ' %' : '—' }}
            </td>
            <td>
                {{ number_format($datasetSummary['validation_count'], 0, ',', ' ') }}<br>
                {{ $datasetSummary['validation_ratio'] !== null ? number_format($datasetSummary['validation_ratio'] * 100, 2, ',', ' ') . ' %' : '—' }}
            </td>
            <td>
                {{ number_format($datasetSummary['test_count'], 0, ',', ' ') }}<br>
                {{ $datasetSummary['test_ratio'] !== null ? number_format($datasetSummary['test_ratio'] * 100, 2, ',', ' ') . ' %' : '—' }}
            </td>
            <td>{{ $datasetSummary['seed'] ?? '—' }}</td>
        </tr>
    </table>

    @if($datasetSummary['corpus_hash'])
        <p class="hash">
            <strong>Empreinte SHA-256 :</strong>
            {{ $datasetSummary['corpus_hash'] }}
        </p>
    @endif
</div>

<div class="section no-break">
    <div class="section-title">4. Protocole scientifique figé</div>

    <div class="{{ $protocolComplete ? 'ok' : 'warning' }}">
        <strong>
            {{ $protocolComplete ? 'Métadonnées scientifiques complètes.' : 'Métadonnées scientifiques incomplètes.' }}
        </strong>

        {{ $protocolComplete
            ? 'Les principaux paramètres communs de tokenisation, optimisation, décodage et évaluation sont enregistrés avec la campagne.'
            : 'Certaines informations requises manquent, notamment pour les anciennes campagnes.' }}
    </div>

    <table>
        <tr>
            <th>Tokenizer</th>
            <td>{{ $formatProtocolValue($scientificProtocol['tokenizer'] ?? null) }}</td>
            <th>Vocab. source</th>
            <td>{{ $formatProtocolValue($scientificProtocol['source_vocab_size'] ?? null) }}</td>
        </tr>
        <tr>
            <th>Vocab. cible</th>
            <td>{{ $formatProtocolValue($scientificProtocol['target_vocab_size'] ?? null) }}</td>
            <th>Optimiseur</th>
            <td>{{ $formatProtocolValue($scientificProtocol['optimizer'] ?? null) }}</td>
        </tr>
        <tr>
            <th>Critère checkpoint</th>
            <td>{{ $formatProtocolValue($scientificProtocol['checkpoint_metric'] ?? null) }}</td>
            <th>Décodage</th>
            <td>{{ $formatProtocolValue($scientificProtocol['decoding'] ?? null) }}</td>
        </tr>
        <tr>
            <th>Beam size</th>
            <td>{{ $formatProtocolValue($scientificProtocol['beam_size'] ?? null) }}</td>
            <th>Length penalty</th>
            <td>{{ $formatProtocolValue($scientificProtocol['length_penalty'] ?? null) }}</td>
        </tr>
        <tr>
            <th>No-repeat n-gram</th>
            <td>{{ $formatProtocolValue($scientificProtocol['no_repeat_ngram_size'] ?? null) }}</td>
            <th>Longueur max.</th>
            <td>{{ $formatProtocolValue($scientificProtocol['max_translation_length'] ?? null) }}</td>
        </tr>
        <tr>
            <th>Protocole d’évaluation</th>
            <td>{{ $formatProtocolValue($scientificProtocol['evaluation_protocol_name'] ?? null) }}</td>
            <th>Version</th>
            <td>{{ $formatProtocolValue($scientificProtocol['evaluation_protocol_version'] ?? null) }}</td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-title">5. Hyperparamètres par architecture</div>

    <p class="muted">
        Les paramètres spécifiques à l’architecture, notamment Hidden ou le nombre de têtes,
        peuvent différer sans invalider l’homogénéité des conditions communes.
    </p>

    <table class="tiny">
        <tr>
            <th>Architecture</th>
            <th>Tokenizer</th>
            <th>Voc. S</th>
            <th>Voc. C</th>
            <th>Epochs</th>
            <th>Batch</th>
            <th>LR</th>
            <th>Emb.</th>
            <th>Hidden</th>
            <th>Couches</th>
            <th>Têtes</th>
            <th>Dropout</th>
            <th>Seed</th>
            <th>Opt.</th>
            <th>Checkpoint</th>
        </tr>

        @foreach($models as $model)
            @php
                $s = $modelSnapshots[$model->id] ?? [];
            @endphp

            <tr>
                <td>{{ $archName($model->architecture) }}</td>
                <td>{{ $s['tokenizer'] ?? '—' }}</td>
                <td>{{ $s['source_vocab_size'] ?? '—' }}</td>
                <td>{{ $s['target_vocab_size'] ?? '—' }}</td>
                <td>{{ $s['epochs'] ?? '—' }}</td>
                <td>{{ $s['batch_size'] ?? '—' }}</td>
                <td>{{ $s['learning_rate'] ?? '—' }}</td>
                <td>{{ $s['embedding_dim'] ?? '—' }}</td>
                <td>{{ $s['hidden_dim'] ?? '—' }}</td>
                <td>{{ $s['num_layers'] ?? '—' }}</td>
                <td>{{ $s['num_heads'] ?? '—' }}</td>
                <td>{{ $s['dropout'] ?? '—' }}</td>
                <td>{{ $s['seed'] ?? '—' }}</td>
                <td>{{ $s['optimizer'] ?? '—' }}</td>
                <td>{{ $s['checkpoint_metric'] ?? '—' }}</td>
            </tr>
        @endforeach
    </table>
</div>

<div class="section">
    <div class="section-title">6. Résultats expérimentaux</div>

    <p class="muted">
        BLEU ↑ et chrF ↑ : plus élevé est préférable.
        TER ↓ et pertes ↓ : plus faible est préférable.
    </p>

    <table>
        <tr>
            <th>Architecture</th>
            <th>Best epoch</th>
            <th>BLEU ↑</th>
            <th>chrF ↑</th>
            <th>TER ↓</th>
            <th>Train Loss ↓</th>
            <th>Val Loss ↓</th>
            <th>Durée</th>
            <th>Paramètres</th>
        </tr>

        @foreach($models as $model)
            @php
                $s = $modelSnapshots[$model->id] ?? [];
                $d = (int) ($model->training_duration_seconds ?? 0);
                $duration = $model->training_duration_seconds !== null
                    ? sprintf(
                        '%02d:%02d:%02d',
                        intdiv($d, 3600),
                        intdiv($d % 3600, 60),
                        $d % 60
                    )
                    : '—';
                $params = data_get($model->metrics, 'total_parameters');
            @endphp

            <tr>
                <td>{{ $archName($model->architecture) }}</td>
                <td>{{ $s['best_epoch'] ?? '—' }}</td>
                <td>{{ $model->bleu_score !== null ? number_format((float) $model->bleu_score, 4, ',', ' ') : '—' }}</td>
                <td>{{ $model->chrf_score !== null ? number_format((float) $model->chrf_score, 4, ',', ' ') : '—' }}</td>
                <td>{{ $model->ter_score !== null ? number_format((float) $model->ter_score, 4, ',', ' ') : '—' }}</td>
                <td>{{ $model->training_loss !== null ? number_format((float) $model->training_loss, 4, ',', ' ') : '—' }}</td>
                <td>{{ $model->validation_loss !== null ? number_format((float) $model->validation_loss, 4, ',', ' ') : '—' }}</td>
                <td>{{ $duration }}</td>
                <td>{{ $params !== null ? number_format((int) $params, 0, ',', ' ') : '—' }}</td>
            </tr>
        @endforeach
    </table>
</div>

<div class="section">
    <div class="section-title">7. Paramètres de décodage et d’évaluation par modèle</div>

    <table>
        <tr>
            <th>Architecture</th>
            <th>Décodage</th>
            <th>Beam</th>
            <th>Length penalty</th>
            <th>No-repeat n-gram</th>
            <th>Longueur max.</th>
            <th>Protocole</th>
            <th>Version</th>
        </tr>

        @foreach($models as $model)
            @php
                $s = $modelSnapshots[$model->id] ?? [];
            @endphp

            <tr>
                <td>{{ $archName($model->architecture) }}</td>
                <td>{{ $s['decoding'] ?? '—' }}</td>
                <td>{{ $s['beam_size'] ?? '—' }}</td>
                <td>{{ $s['length_penalty'] ?? '—' }}</td>
                <td>{{ $s['no_repeat_ngram_size'] ?? '—' }}</td>
                <td>{{ $s['max_translation_length'] ?? '—' }}</td>
                <td>{{ $s['evaluation_protocol_name'] ?? '—' }}</td>
                <td>{{ $s['evaluation_protocol_version'] ?? '—' }}</td>
            </tr>
        @endforeach
    </table>
</div>

<div class="section">
    <div class="section-title">8. Classements par métrique</div>

    <table>
        <tr>
            <th>Critère</th>
            <th>Modèle</th>
            <th>Valeur</th>
        </tr>

        <tr>
            <td>Meilleur BLEU</td>
            <td>{{ $bestBleu?->name ?? '—' }}</td>
            <td>{{ $bestBleu ? number_format((float) $bestBleu->bleu_score, 4, ',', ' ') : '—' }}</td>
        </tr>

        <tr>
            <td>Meilleur chrF</td>
            <td>{{ $bestChrf?->name ?? '—' }}</td>
            <td>{{ $bestChrf ? number_format((float) $bestChrf->chrf_score, 4, ',', ' ') : '—' }}</td>
        </tr>

        <tr>
            <td>Meilleur TER</td>
            <td>{{ $bestTer?->name ?? '—' }}</td>
            <td>{{ $bestTer ? number_format((float) $bestTer->ter_score, 4, ',', ' ') : '—' }}</td>
        </tr>

        <tr>
            <td>Meilleure Val Loss</td>
            <td>{{ $bestValidationLoss?->name ?? '—' }}</td>
            <td>{{ $bestValidationLoss ? number_format((float) $bestValidationLoss->validation_loss, 4, ',', ' ') : '—' }}</td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-title">9. Efficacité computationnelle</div>

    <table>
        <tr>
            <th>Architecture</th>
            <th>Durée</th>
            <th>Paramètres</th>
            <th>Best epoch</th>
            <th>Val Loss ↓</th>
        </tr>

        @foreach($models as $model)
            @php
                $s = $modelSnapshots[$model->id] ?? [];
                $durationSeconds = (int) ($model->training_duration_seconds ?? 0);
                $durationText = $model->training_duration_seconds !== null
                    ? sprintf(
                        '%02d:%02d:%02d',
                        intdiv($durationSeconds, 3600),
                        intdiv($durationSeconds % 3600, 60),
                        $durationSeconds % 60
                    )
                    : '—';
                $totalParameters = data_get($model->metrics, 'total_parameters');
            @endphp

            <tr>
                <td>{{ $archName($model->architecture) }}</td>
                <td>{{ $durationText }}</td>
                <td>{{ $totalParameters !== null ? number_format((int) $totalParameters, 0, ',', ' ') : '—' }}</td>
                <td>{{ $s['best_epoch'] ?? '—' }}</td>
                <td>{{ $model->validation_loss !== null ? number_format((float) $model->validation_loss, 4, ',', ' ') : '—' }}</td>
            </tr>
        @endforeach
    </table>

    <p>
        La qualité doit être mise en regard du temps d'apprentissage,
        de la taille du modèle et de sa capacité de généralisation.
    </p>
</div>

<div class="section">
    <div class="section-title">10. Synthèse multi-indicateurs KÉLOU</div>

    <div class="box">
        <strong>Score global KÉLOU :</strong>
        indicateur interne de synthèse des rangs.
        Il facilite la comparaison mais ne constitue pas une métrique scientifique standard
        et ne remplace ni BLEU, ni chrF, ni TER.

        @if($bestGlobalModel)
            Premier :
            <strong>{{ $bestGlobalModel->name }}</strong>
            ({{ $globalScores[$bestGlobalModel->id] ?? 0 }} points).
        @endif
    </div>
</div>

<div class="section">
    <div class="section-title">11. Analyse scientifique</div>

    <ul>
        @foreach($interpretation as $line)
            <li>{{ $line }}</li>
        @endforeach
    </ul>

    <div class="box">
        <strong>Principe d'interprétation :</strong>
        BLEU, chrF et TER décrivent des dimensions complémentaires.
        Leur lecture doit être combinée avec les pertes, le coût computationnel,
        le best epoch, la stabilité du protocole expérimental
        et l'analyse qualitative des traductions.
    </div>

    @if($isTechnicalCampaign)
        <div class="warning">
            <strong>Campagne technique :</strong>
            les écarts observés valident surtout le fonctionnement de la chaîne expérimentale
            et ne permettent pas de déclarer définitivement une architecture supérieure.
        </div>
    @endif
</div>

<div class="section">
    <div class="section-title">12. Reproductibilité</div>

    <p>
        <strong>Dataset :</strong>
        la version utilisée, la répartition Train/Validation/Test,
        la seed et l'empreinte disponible sont conservées avec la campagne.
    </p>

    <p>
        <strong>Configuration :</strong>
        les hyperparamètres proviennent de la campagne et des modèles enregistrés ;
        les paramètres globaux actuels ne réécrivent pas une expérience passée.
    </p>

    <p>
        <strong>Snapshot scientifique :</strong>
        tokenizer, tailles de vocabulaire, optimiseur, critère de checkpoint,
        paramètres de décodage et protocole d'évaluation sont conservés avec les modèles
        lorsqu'ils sont disponibles.
    </p>

    <p>
        <strong>Homogénéité :</strong>
        le statut d'homogénéité est calculé sur les paramètres scientifiques communs
        exigés pour une comparaison équitable.
    </p>

    <p>
        <strong>Traçabilité :</strong>
        architectures, métriques, pertes, best epoch, durées,
        nombre de paramètres et informations de tokenisation
        restent rattachés aux modèles de la campagne.
    </p>
</div>

<div class="section">
    <div class="section-title">13. Limites et portée</div>

    <p>
        <strong>Métriques automatiques :</strong>
        elles ne suffisent pas à juger seules la fidélité sémantique et la naturalité.
    </p>

    <p>
        <strong>Évaluation humaine :</strong>
        une analyse qualitative par des locuteurs compétents reste souhaitable.
    </p>

    <p>
        <strong>Campagnes courtes :</strong>
        une expérience très courte valide le pipeline mais ne permet pas
        d'estimer les performances après convergence.
    </p>

    <p>
        <strong>Anciennes campagnes :</strong>
        les campagnes créées avant le renforcement du snapshot scientifique
        peuvent présenter des métadonnées incomplètes.
    </p>

    <p>
        <strong>Portée :</strong>
        les conclusions restent liées au corpus, à la direction arabe tchadien romanisé
        vers français et au protocole étudié.
    </p>
</div>

<div class="section">
    <div class="section-title">14. Conclusion</div>

    @if($isTechnicalCampaign)
        <p>
            Cette campagne confirme principalement le fonctionnement cohérent du pipeline KÉLOU :
            préparation des données, tokenisation, entraînement des architectures,
            décodage et calcul des métriques.
            Une campagne complète conduite jusqu'à convergence sous un protocole figé
            et avec des métadonnées scientifiques complètes doit servir de base
            aux conclusions du mémoire.
        </p>
    @else
        <p>
            Le choix d'une architecture KÉLOU ne doit pas reposer sur une métrique unique.
            La conclusion doit combiner BLEU, chrF, TER, les pertes de validation,
            le best epoch, l'efficacité computationnelle, la stabilité du protocole expérimental
            et l'analyse qualitative des traductions.
            Le score global KÉLOU soutient cette synthèse sans remplacer
            les métriques scientifiques ni l'évaluation linguistique.
        </p>
    @endif
</div>

</body>
</html>

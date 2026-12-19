<x-app-layout>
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

    <div class="mx-auto max-w-7xl space-y-8">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Rapport scientifique KÉLOU</h1>
                <p class="mt-2 text-gray-500">
                    Synthèse expérimentale de la campagne
                    <strong>{{ $campaign->name }}</strong>.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a
                    href="{{ route('campaigns.comparison', $campaign) }}"
                    class="rounded-xl border border-blue-300 bg-white px-5 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50"
                >
                    Comparaison
                </a>

                @if(Route::has('campaigns.report.pdf'))
                    <a
                        href="{{ route('campaigns.report.pdf', $campaign) }}"
                        class="rounded-xl bg-red-600 px-5 py-3 text-sm font-semibold text-white hover:bg-red-700"
                    >
                        Exporter en PDF
                    </a>
                @endif

                <a
                    href="{{ route('campaigns.index') }}"
                    class="rounded-xl border border-gray-300 bg-white px-5 py-3 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Retour aux campagnes
                </a>
            </div>
        </div>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 md:flex-row md:justify-between">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">1. Identification de l'expérience</h2>
                    <p class="mt-3 text-sm text-gray-600">
                        Campagne : <strong>{{ $campaign->name }}</strong>
                    </p>
                    <p class="mt-1 text-sm text-gray-600">
                        Dataset : <strong>{{ $datasetSummary['name'] ?? '—' }}</strong>
                    </p>
                    <p class="mt-1 text-sm text-gray-600">
                        Statut : <strong>{{ ucfirst($campaign->status) }}</strong>
                    </p>
                    <p class="mt-1 text-sm text-gray-600">
                        Modèles terminés : <strong>{{ $report['completed_models'] }}</strong>
                    </p>
                </div>

                <div class="text-sm text-gray-500">
                    Rapport généré le<br>
                    <strong class="text-gray-900">
                        {{ $report['generated_at']->format('d/m/Y H:i') }}
                    </strong>
                </div>
            </div>

            @if($isTechnicalCampaign)
                <div class="mt-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
                    <strong>Campagne technique :</strong>
                    cette expérience sert à valider le pipeline KÉLOU.
                    Ses métriques ne doivent pas être utilisées comme résultats scientifiques définitifs du mémoire.
                </div>
            @endif

            <div class="mt-4 rounded-xl border {{ $homogeneous ? 'border-green-200 bg-green-50 text-green-800' : 'border-yellow-200 bg-yellow-50 text-yellow-800' }} p-4 text-sm">
                <strong>
                    {{ $homogeneous ? 'Protocole expérimental homogène.' : 'Attention : protocole non totalement homogène ou insuffisamment documenté.' }}
                </strong>

                {{ $homogeneous
                    ? ' Les paramètres scientifiques communs requis sont présents et identiques entre les architectures.'
                    : ' Certaines conditions diffèrent entre les modèles ou des métadonnées nécessaires manquent ; la comparaison doit être interprétée avec prudence.' }}
            </div>
        </section>

        <section class="rounded-2xl border border-blue-200 bg-blue-50 p-6">
            <h2 class="text-xl font-bold text-blue-900">2. Définitions des termes et métriques</h2>

            <p class="mt-2 text-sm leading-6 text-blue-800">
                Les termes sont définis avant les résultats afin de rendre leur lecture
                et leur interprétation explicites.
            </p>

            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($definitions as $item)
                    <div class="rounded-xl bg-white p-5">
                        <p class="font-bold text-gray-900">{{ $item['term'] }}</p>
                        <p class="mt-2 text-sm leading-6 text-gray-600">
                            {{ $item['definition'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">3. Dataset et répartition expérimentale</h2>

            <p class="mt-2 text-sm text-gray-500">
                Ces valeurs proviennent de la version du dataset associée à cette campagne,
                et non des paramètres globaux actuels.
            </p>

            <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach([
                    ['Total', $datasetSummary['total_entries'], null],
                    ['Train', $datasetSummary['train_count'], $datasetSummary['train_ratio']],
                    ['Validation', $datasetSummary['validation_count'], $datasetSummary['validation_ratio']],
                    ['Test', $datasetSummary['test_count'], $datasetSummary['test_ratio']],
                ] as [$label, $count, $ratio])
                    <div class="rounded-xl bg-gray-50 p-4">
                        <p class="text-xs font-semibold uppercase text-gray-500">{{ $label }}</p>
                        <p class="mt-2 text-xl font-bold">
                            {{ number_format((int) $count, 0, ',', ' ') }}
                        </p>

                        @if($ratio !== null)
                            <p class="mt-1 text-xs text-gray-600">
                                {{ number_format((float) $ratio * 100, 2, ',', ' ') }} %
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
                <p>
                    <span class="text-gray-500">Seed dataset :</span>
                    <strong>{{ $datasetSummary['seed'] ?? '—' }}</strong>
                </p>

                <p class="break-all">
                    <span class="text-gray-500">Empreinte SHA-256 :</span>
                    <strong>{{ $datasetSummary['corpus_hash'] ?? '—' }}</strong>
                </p>
            </div>
        </section>

        <section class="rounded-2xl border border-indigo-200 bg-indigo-50 p-6">
            <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                <div>
                    <h2 class="text-xl font-bold text-indigo-900">4. Protocole scientifique figé</h2>
                    <p class="mt-2 text-sm leading-6 text-indigo-900">
                        Cette section décrit les paramètres communs de tokenisation,
                        d’optimisation, de décodage et d’évaluation enregistrés avec la campagne.
                    </p>
                </div>

                <div class="rounded-full px-4 py-2 text-xs font-bold {{ $protocolComplete ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-900' }}">
                    {{ $protocolComplete ? 'Métadonnées complètes' : 'Métadonnées incomplètes' }}
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['Tokenizer', $scientificProtocol['tokenizer'] ?? null],
                    ['Vocabulaire source', $scientificProtocol['source_vocab_size'] ?? null],
                    ['Vocabulaire cible', $scientificProtocol['target_vocab_size'] ?? null],
                    ['Optimiseur', $scientificProtocol['optimizer'] ?? null],
                    ['Critère checkpoint', $scientificProtocol['checkpoint_metric'] ?? null],
                    ['Décodage', $scientificProtocol['decoding'] ?? null],
                    ['Beam size', $scientificProtocol['beam_size'] ?? null],
                    ['Length penalty', $scientificProtocol['length_penalty'] ?? null],
                    ['No-repeat n-gram', $scientificProtocol['no_repeat_ngram_size'] ?? null],
                    ['Longueur max.', $scientificProtocol['max_translation_length'] ?? null],
                    ['Protocole d’évaluation', $scientificProtocol['evaluation_protocol_name'] ?? null],
                    ['Version du protocole', $scientificProtocol['evaluation_protocol_version'] ?? null],
                ] as [$label, $value])
                    <div class="rounded-xl bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                            {{ $label }}
                        </p>
                        <p class="mt-2 break-words text-base font-bold text-gray-900">
                            {{ $formatProtocolValue($value) }}
                        </p>
                    </div>
                @endforeach
            </div>

            @if(! $protocolComplete)
                <div class="mt-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                    <strong>Attention :</strong>
                    certaines métadonnées du protocole scientifique ne sont pas disponibles.
                    Cela peut concerner une campagne créée avant la mise en place du snapshot scientifique renforcé.
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">5. Hyperparamètres par architecture</h2>

            <p class="mt-2 text-sm text-gray-500">
                Les paramètres ci-dessous proviennent en priorité du snapshot enregistré avec chaque modèle.
                Les paramètres spécifiques à l’architecture, tels que Hidden ou le nombre de têtes,
                peuvent légitimement différer.
            </p>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-3 text-left">Architecture</th>
                            <th class="px-3 py-3">Tokenizer</th>
                            <th class="px-3 py-3">Voc. source</th>
                            <th class="px-3 py-3">Voc. cible</th>
                            <th class="px-3 py-3">Epochs</th>
                            <th class="px-3 py-3">Batch</th>
                            <th class="px-3 py-3">LR</th>
                            <th class="px-3 py-3">Embedding</th>
                            <th class="px-3 py-3">Hidden</th>
                            <th class="px-3 py-3">Couches</th>
                            <th class="px-3 py-3">Têtes</th>
                            <th class="px-3 py-3">Dropout</th>
                            <th class="px-3 py-3">Seed</th>
                            <th class="px-3 py-3">Optimiseur</th>
                            <th class="px-3 py-3">Checkpoint</th>
                            <th class="px-3 py-3">Décodage</th>
                            <th class="px-3 py-3">Beam</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        @foreach($models as $model)
                            @php
                                $s = $modelSnapshots[$model->id] ?? [];
                            @endphp

                            <tr>
                                <td class="px-3 py-3 font-semibold">
                                    {{ $archName($model->architecture) }}
                                </td>
                                <td class="px-3 py-3 text-center">{{ $s['tokenizer'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['source_vocab_size'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['target_vocab_size'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['epochs'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['batch_size'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['learning_rate'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['embedding_dim'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['hidden_dim'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['num_layers'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['num_heads'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['dropout'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['seed'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['optimizer'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['checkpoint_metric'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['decoding'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['beam_size'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 p-6">
                <h2 class="text-xl font-bold text-gray-900">6. Résultats expérimentaux</h2>
                <p class="mt-2 text-sm text-gray-500">
                    BLEU ↑ et chrF ↑ : plus élevé est préférable.
                    TER ↓ et pertes ↓ : plus faible est préférable.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Architecture</th>
                            <th class="px-4 py-3">Best epoch</th>
                            <th class="px-4 py-3">BLEU ↑</th>
                            <th class="px-4 py-3">chrF ↑</th>
                            <th class="px-4 py-3">TER ↓</th>
                            <th class="px-4 py-3">Train Loss ↓</th>
                            <th class="px-4 py-3">Val Loss ↓</th>
                            <th class="px-4 py-3">Durée</th>
                            <th class="px-4 py-3">Paramètres</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        @foreach($models as $model)
                            @php
                                $s = $modelSnapshots[$model->id] ?? [];
                                $d = (int) ($model->training_duration_seconds ?? 0);
                                $params = data_get($model->metrics, 'total_parameters');
                                $duration = $model->training_duration_seconds !== null
                                    ? sprintf(
                                        '%02d:%02d:%02d',
                                        intdiv($d, 3600),
                                        intdiv($d % 3600, 60),
                                        $d % 60
                                    )
                                    : '—';
                            @endphp

                            <tr>
                                <td class="px-4 py-4 font-semibold">
                                    {{ $archName($model->architecture) }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    {{ $s['best_epoch'] ?? '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    {{ $model->bleu_score !== null ? number_format((float) $model->bleu_score, 4, ',', ' ') : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    {{ $model->chrf_score !== null ? number_format((float) $model->chrf_score, 4, ',', ' ') : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    {{ $model->ter_score !== null ? number_format((float) $model->ter_score, 4, ',', ' ') : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    {{ $model->training_loss !== null ? number_format((float) $model->training_loss, 4, ',', ' ') : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">
                                    {{ $model->validation_loss !== null ? number_format((float) $model->validation_loss, 4, ',', ' ') : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">{{ $duration }}</td>
                                <td class="px-4 py-4 text-center">
                                    {{ $params !== null ? number_format((int) $params, 0, ',', ' ') : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">7. Paramètres de décodage et d’évaluation par modèle</h2>

            <p class="mt-2 text-sm text-gray-500">
                Cette table permet de vérifier que les métriques des architectures ont été calculées
                dans des conditions de décodage et d’évaluation comparables.
            </p>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-3 text-left">Architecture</th>
                            <th class="px-3 py-3">Décodage</th>
                            <th class="px-3 py-3">Beam</th>
                            <th class="px-3 py-3">Length penalty</th>
                            <th class="px-3 py-3">No-repeat n-gram</th>
                            <th class="px-3 py-3">Longueur max.</th>
                            <th class="px-3 py-3">Protocole</th>
                            <th class="px-3 py-3">Version</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        @foreach($models as $model)
                            @php
                                $s = $modelSnapshots[$model->id] ?? [];
                            @endphp

                            <tr>
                                <td class="px-3 py-3 font-semibold">
                                    {{ $archName($model->architecture) }}
                                </td>
                                <td class="px-3 py-3 text-center">{{ $s['decoding'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['beam_size'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['length_penalty'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['no_repeat_ngram_size'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['max_translation_length'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['evaluation_protocol_name'] ?? '—' }}</td>
                                <td class="px-3 py-3 text-center">{{ $s['evaluation_protocol_version'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">8. Classements par métrique</h2>

            <p class="mt-2 text-sm text-gray-500">
                Cette lecture sépare les critères afin d’éviter qu’un score agrégé
                masque les différences entre les architectures.
            </p>

            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-blue-50 p-4">
                    <p class="text-sm text-gray-500">Meilleur BLEU</p>
                    <p class="mt-1 font-bold">{{ $bestBleu?->name ?? '—' }}</p>
                    <p class="text-2xl font-bold text-blue-700">
                        {{ $bestBleu ? number_format((float) $bestBleu->bleu_score, 4, ',', ' ') : '—' }}
                    </p>
                </div>

                <div class="rounded-xl bg-green-50 p-4">
                    <p class="text-sm text-gray-500">Meilleur chrF</p>
                    <p class="mt-1 font-bold">{{ $bestChrf?->name ?? '—' }}</p>
                    <p class="text-2xl font-bold text-green-700">
                        {{ $bestChrf ? number_format((float) $bestChrf->chrf_score, 4, ',', ' ') : '—' }}
                    </p>
                </div>

                <div class="rounded-xl bg-purple-50 p-4">
                    <p class="text-sm text-gray-500">Meilleur TER</p>
                    <p class="mt-1 font-bold">{{ $bestTer?->name ?? '—' }}</p>
                    <p class="text-2xl font-bold text-purple-700">
                        {{ $bestTer ? number_format((float) $bestTer->ter_score, 4, ',', ' ') : '—' }}
                    </p>
                </div>

                <div class="rounded-xl bg-gray-50 p-4">
                    <p class="text-sm text-gray-500">Meilleure Val Loss</p>
                    <p class="mt-1 font-bold">{{ $bestValidationLoss?->name ?? '—' }}</p>
                    <p class="text-2xl font-bold">
                        {{ $bestValidationLoss ? number_format((float) $bestValidationLoss->validation_loss, 4, ',', ' ') : '—' }}
                    </p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">9. Efficacité computationnelle</h2>

            <p class="mt-2 text-sm text-gray-500">
                La qualité de traduction est complétée par le coût d’entraînement
                et la taille du modèle lorsque ces informations ont été enregistrées.
            </p>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Architecture</th>
                            <th class="px-4 py-3 text-center">Durée d’entraînement</th>
                            <th class="px-4 py-3 text-center">Paramètres</th>
                            <th class="px-4 py-3 text-center">Best epoch</th>
                            <th class="px-4 py-3 text-center">Val Loss ↓</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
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
                                <td class="px-4 py-4 font-semibold">
                                    {{ $archName($model->architecture) }}
                                </td>
                                <td class="px-4 py-4 text-center">{{ $durationText }}</td>
                                <td class="px-4 py-4 text-center">
                                    {{ $totalParameters !== null ? number_format((int) $totalParameters, 0, ',', ' ') : '—' }}
                                </td>
                                <td class="px-4 py-4 text-center">{{ $s['best_epoch'] ?? '—' }}</td>
                                <td class="px-4 py-4 text-center">
                                    {{ $model->validation_loss !== null ? number_format((float) $model->validation_loss, 4, ',', ' ') : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="mt-4 text-sm leading-6 text-gray-600">
                Une architecture ne doit donc pas être retenue uniquement parce qu’elle obtient
                le meilleur score automatique : le temps d’apprentissage, le nombre de paramètres
                et la capacité de généralisation doivent également être considérés.
            </p>
        </section>

        <section class="rounded-2xl border border-indigo-200 bg-indigo-50 p-6">
            <h2 class="text-xl font-bold text-indigo-900">10. Synthèse multi-indicateurs KÉLOU</h2>

            <p class="mt-2 text-sm leading-6 text-indigo-900">
                Le score global KÉLOU est un indicateur interne de synthèse fondé sur plusieurs rangs.
                Il facilite la lecture comparative mais ne constitue pas une métrique scientifique standard
                et ne remplace ni BLEU, ni chrF, ni TER.
            </p>

            @if($bestGlobalModel)
                <div class="mt-5 rounded-xl bg-white p-5">
                    <p class="text-sm text-gray-500">Premier au classement interne KÉLOU</p>
                    <p class="mt-1 text-lg font-bold text-gray-900">{{ $bestGlobalModel->name }}</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-700">
                        {{ $globalScores[$bestGlobalModel->id] ?? 0 }} points
                    </p>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-gray-900">11. Analyse scientifique</h2>

            <ul class="mt-4 list-disc space-y-3 pl-6 text-sm leading-6 text-gray-700">
                @foreach($interpretation as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>

            <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm leading-6 text-blue-900">
                <strong>Principe d’interprétation :</strong>
                les métriques automatiques évaluent des dimensions complémentaires.
                BLEU mesure principalement le recouvrement en n-grammes,
                chrF exploite les caractères et TER estime l’effort d’édition.
                Une conclusion robuste doit donc considérer conjointement ces métriques,
                les pertes d’apprentissage, le coût computationnel et l’analyse qualitative des sorties.
            </div>

            @if($isTechnicalCampaign)
                <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                    <strong>Interprétation de cette campagne :</strong>
                    comme il s’agit d’une campagne technique courte, les écarts observés servent
                    avant tout à vérifier le fonctionnement cohérent de la chaîne d’entraînement
                    et d’évaluation. Ils ne doivent pas être utilisés pour déclarer définitivement
                    une architecture supérieure.
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-green-200 bg-green-50 p-6">
            <h2 class="text-xl font-bold text-green-900">12. Reproductibilité</h2>

            <div class="mt-4 space-y-3 text-sm leading-6 text-green-900">
                <p>
                    <strong>Dataset :</strong>
                    le rapport conserve la version du dataset réellement associée à la campagne,
                    sa répartition Train/Validation/Test, sa seed et son empreinte lorsque celle-ci est disponible.
                </p>

                <p>
                    <strong>Configuration :</strong>
                    les hyperparamètres affichés proviennent de la campagne et des modèles enregistrés.
                    Les paramètres globaux actuels de KÉLOU ne réécrivent donc pas rétroactivement une expérience ancienne.
                </p>

                <p>
                    <strong>Snapshot scientifique :</strong>
                    tokenizer, tailles de vocabulaire, optimiseur, critère de checkpoint,
                    paramètres de décodage et protocole d’évaluation sont conservés avec les modèles
                    lorsqu’ils sont disponibles.
                </p>

                <p>
                    <strong>Homogénéité :</strong>
                    le statut d’homogénéité est calculé à partir des paramètres scientifiques communs
                    exigés pour une comparaison équitable ; les paramètres strictement spécifiques
                    à une architecture ne sont pas utilisés pour invalider artificiellement la comparaison.
                </p>

                <p>
                    <strong>Traçabilité :</strong>
                    architectures, métriques, pertes, best epoch, durées, nombre de paramètres
                    et informations de tokenisation restent rattachés aux modèles de la campagne.
                </p>
            </div>
        </section>

        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6">
            <h2 class="text-xl font-bold text-amber-900">13. Limites et portée</h2>

            <div class="mt-4 space-y-3 text-sm leading-6 text-amber-900">
                <p>
                    <strong>Métriques automatiques :</strong>
                    elles ne suffisent pas à elles seules pour juger la qualité linguistique,
                    la fidélité sémantique ou la naturalité des traductions.
                </p>

                <p>
                    <strong>Évaluation humaine :</strong>
                    une analyse qualitative et, lorsque possible, une évaluation par des locuteurs
                    compétents en arabe tchadien et en français restent nécessaires.
                </p>

                <p>
                    <strong>Campagnes courtes :</strong>
                    une expérience très courte peut valider le pipeline technique mais ne permet pas
                    d’estimer la performance finale d’une architecture après convergence.
                </p>

                <p>
                    <strong>Anciennes campagnes :</strong>
                    les expériences créées avant le renforcement du snapshot scientifique peuvent
                    présenter des métadonnées incomplètes ; leur comparabilité complète ne doit pas
                    être affirmée au même niveau que celle des nouvelles campagnes.
                </p>

                <p>
                    <strong>Portée :</strong>
                    les conclusions restent liées au corpus, à la direction de traduction
                    arabe tchadien romanisé vers français, au protocole expérimental
                    et aux versions de modèles étudiées.
                </p>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-900 bg-gray-900 p-6 text-white shadow-sm">
            <h2 class="text-xl font-bold">14. Conclusion</h2>

            @if($isTechnicalCampaign)
                <p class="mt-4 text-sm leading-7 text-gray-200">
                    Cette campagne confirme principalement que le pipeline expérimental KÉLOU
                    peut exécuter de manière cohérente la préparation des données, la tokenisation,
                    l’entraînement des architectures comparées, le décodage et le calcul des métriques.
                    Une campagne complète, conduite jusqu’à convergence sous un protocole figé
                    et avec des métadonnées scientifiques complètes, doit servir de base aux conclusions du mémoire.
                </p>
            @else
                <p class="mt-4 text-sm leading-7 text-gray-200">
                    Les résultats montrent que le choix d’une architecture KÉLOU ne doit pas reposer
                    sur une métrique unique. L’interprétation finale doit combiner BLEU, chrF, TER,
                    les pertes de validation, le best epoch, l’efficacité computationnelle,
                    la stabilité du protocole expérimental et l’examen qualitatif des traductions.
                    Le classement global KÉLOU peut soutenir cette synthèse, mais les métriques scientifiques
                    et l’évaluation linguistique restent les références principales pour justifier le modèle retenu.
                </p>
            @endif
        </section>
    </div>
</x-app-layout>

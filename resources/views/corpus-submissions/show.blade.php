<x-app-layout>

    <div class="mx-auto max-w-5xl space-y-6">

        {{-- ============================================================
             EN-TÊTE
        ============================================================ --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="text-2xl font-bold text-slate-900">
                    Examen d'une donnée linguistique
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Proposition #{{ $corpusSubmission->id }}
                </p>
            </div>

            <a
                href="{{ route('corpus-submissions.index') }}"
                class="inline-flex items-center justify-center rounded-xl
                       border border-slate-300 bg-white px-4 py-2.5
                       text-sm font-semibold text-slate-700
                       hover:bg-slate-50"
            >
                Retour à la liste
            </a>

        </div>


        {{-- ============================================================
             MESSAGES
        ============================================================ --}}
        @if (session('success'))

            <div class="rounded-2xl border border-green-200
                        bg-green-50 p-4 text-sm font-medium
                        text-green-800">
                {{ session('success') }}
            </div>

        @endif


        @if (session('warning'))

            <div class="rounded-2xl border border-amber-200
                        bg-amber-50 p-4 text-sm font-medium
                        text-amber-800">
                {{ session('warning') }}
            </div>

        @endif


        @if ($errors->any())

            <div class="rounded-2xl border border-red-200
                        bg-red-50 p-5">

                <h3 class="font-semibold text-red-900">
                    Une erreur empêche l'enregistrement.
                </h3>

                <ul class="mt-3 list-disc space-y-1 pl-5
                           text-sm text-red-700">

                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif


        {{-- ============================================================
             STATUT GLOBAL
        ============================================================ --}}
        <div class="rounded-2xl bg-white p-5 shadow-sm
                    ring-1 ring-slate-200">

            <div class="flex flex-col gap-3 sm:flex-row
                        sm:items-center sm:justify-between">

                <div>

                    <p class="text-xs font-semibold uppercase
                              tracking-wide text-slate-500">
                        État de la proposition
                    </p>

                    <div class="mt-2">

                        @switch($corpusSubmission->status)

                            @case('draft')
                                <span class="inline-flex rounded-full
                                             bg-slate-100 px-3 py-1
                                             text-sm font-semibold
                                             text-slate-700">
                                    Brouillon
                                </span>
                                @break

                            @case('pending')
                                <span class="inline-flex rounded-full
                                             bg-amber-100 px-3 py-1
                                             text-sm font-semibold
                                             text-amber-800">
                                    En attente de validation
                                </span>
                                @break

                            @case('validated')
                                <span class="inline-flex rounded-full
                                             bg-green-100 px-3 py-1
                                             text-sm font-semibold
                                             text-green-800">
                                    Validée
                                </span>
                                @break

                            @case('rejected')
                                <span class="inline-flex rounded-full
                                             bg-red-100 px-3 py-1
                                             text-sm font-semibold
                                             text-red-800">
                                    Rejetée
                                </span>
                                @break

                            @case('imported')
                                <span class="inline-flex rounded-full
                                             bg-blue-100 px-3 py-1
                                             text-sm font-semibold
                                             text-blue-800">
                                    Importée dans le corpus
                                </span>
                                @break

                            @default
                                <span class="inline-flex rounded-full
                                             bg-slate-100 px-3 py-1
                                             text-sm font-semibold
                                             text-slate-700">
                                    {{ $corpusSubmission->status }}
                                </span>

                        @endswitch

                    </div>

                </div>


                @if ($corpusSubmission->validated_at)

                    <div class="text-sm text-slate-500">

                        <span class="font-medium text-slate-700">
                            Dernière décision :
                        </span>

                        {{ $corpusSubmission->validated_at->format('d/m/Y H:i') }}

                    </div>

                @endif

            </div>

        </div>


        {{-- ============================================================
             DONNÉE LINGUISTIQUE
        ============================================================ --}}
        <div class="grid gap-5 lg:grid-cols-2">

            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <p class="text-xs font-semibold uppercase
                          tracking-wide text-slate-500">
                    Arabe tchadien romanisé
                </p>

                <p class="mt-3 break-words text-xl font-bold
                          text-slate-900">
                    {{ $corpusSubmission->source }}
                </p>

                @if ($corpusSubmission->source_normalized)

                    <div class="mt-4 border-t border-slate-100 pt-4">

                        <p class="text-xs font-medium text-slate-500">
                            Forme normalisée
                        </p>

                        <p class="mt-1 text-sm text-slate-700">
                            {{ $corpusSubmission->source_normalized }}
                        </p>

                    </div>

                @endif

            </div>


            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <p class="text-xs font-semibold uppercase
                          tracking-wide text-slate-500">
                    Français
                </p>

                <p class="mt-3 break-words text-xl font-bold
                          text-slate-900">
                    {{ $corpusSubmission->target_fr }}
                </p>


            </div>

        </div>


        {{-- ============================================================
             CONTRÔLES AUTOMATIQUES
        ============================================================ --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm
                    ring-1 ring-slate-200">

            <div>

                <h3 class="text-lg font-bold text-slate-900">
                    Contrôles automatiques
                </h3>

                <p class="mt-1 text-sm text-slate-500">
                    Vérifications effectuées avant toute intégration
                    dans le corpus officiel.
                </p>

            </div>


            <dl class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <dt class="text-sm text-slate-500">
                        Type
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->entry_type }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Nombre de mots
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->source_word_count }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Statut
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->status }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Doublon exact
                    </dt>

                    <dd class="mt-1 font-semibold
                               {{ $corpusSubmission->duplicate_exact
                                    ? 'text-red-600'
                                    : 'text-green-600' }}">

                        {{ $corpusSubmission->duplicate_exact
                            ? 'Oui'
                            : 'Non' }}

                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Conflit de traduction
                    </dt>

                    <dd class="mt-1 font-semibold
                               {{ $corpusSubmission->source_conflict
                                    ? 'text-orange-600'
                                    : 'text-green-600' }}">

                        {{ $corpusSubmission->source_conflict
                            ? 'Oui'
                            : 'Non' }}

                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Éligible entraînement
                    </dt>

                    <dd class="mt-1 font-semibold
                               {{ $corpusSubmission->eligible_for_training
                                    ? 'text-green-600'
                                    : 'text-red-600' }}">

                        {{ $corpusSubmission->eligible_for_training
                            ? 'Oui'
                            : 'Non' }}

                    </dd>
                </div>

            </dl>

        </div>


        {{-- ============================================================
             PROVENANCE / MÉTADONNÉES
        ============================================================ --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm
                    ring-1 ring-slate-200">

            <h3 class="text-lg font-bold text-slate-900">
                Provenance et métadonnées
            </h3>

            <dl class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

                <div>
                    <dt class="text-sm text-slate-500">
                        Domaine
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->domain ?: 'Non renseigné' }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Registre
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->register ?: 'Non renseigné' }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Collecteur
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->collector ?: 'Non renseigné' }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Origine de la source
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->source_origin ?: 'Non renseignée' }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Référence
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->reference_origin ?: 'Non renseignée' }}
                    </dd>
                </div>


                <div>
                    <dt class="text-sm text-slate-500">
                        Campagne
                    </dt>

                    <dd class="mt-1 font-semibold text-slate-900">
                        {{ $corpusSubmission->campaign_code ?: 'Aucune' }}
                    </dd>
                </div>

            </dl>


            @if ($corpusSubmission->notes)

                <div class="mt-6 border-t border-slate-100 pt-5">

                    <p class="text-sm font-medium text-slate-500">
                        Notes
                    </p>

                    <p class="mt-2 whitespace-pre-line text-sm
                              leading-6 text-slate-700">
                        {{ $corpusSubmission->notes }}
                    </p>

                </div>

            @endif

        </div>


        {{-- ============================================================
             PROTECTION ÉVALUATION INDÉPENDANTE
        ============================================================ --}}
        @if ($corpusSubmission->is_independent_evaluation)

            <div class="rounded-2xl border border-purple-200
                        bg-purple-50 p-5">

                <h3 class="font-semibold text-purple-900">
                    Donnée d'évaluation indépendante
                </h3>

                <p class="mt-2 text-sm leading-6 text-purple-700">
                    Cette donnée est protégée. Elle peut être examinée
                    et validée dans le cadre de son protocole
                    d'évaluation, mais elle ne doit pas être utilisée
                    comme donnée d'entraînement.
                </p>

                @if ($corpusSubmission->campaign_code)

                    <p class="mt-3 text-sm text-purple-800">
                        Campagne :
                        <strong>
                            {{ $corpusSubmission->campaign_code }}
                        </strong>
                    </p>

                @endif

            </div>

        @endif


        {{-- ============================================================
             RÉSOLUTION SCIENTIFIQUE D'UN CONFLIT DE TRADUCTION
        ============================================================ --}}
        @if ($corpusSubmission->source_conflict)

            <div class="rounded-2xl border border-orange-200
                        bg-orange-50 p-6">

                <div class="flex flex-col gap-4 lg:flex-row
                            lg:items-start lg:justify-between">

                    <div>
                        <h3 class="text-lg font-bold text-orange-950">
                            Conflit de traduction détecté
                        </h3>

                        <p class="mt-2 max-w-3xl text-sm leading-6 text-orange-800">
                            La même forme source existe déjà avec une autre
                            traduction. Ce signal reste conservé dans KÉLOU,
                            même lorsqu'un expert reconnaît la nouvelle
                            traduction comme une variante linguistique légitime.
                        </p>
                    </div>

                    <div class="shrink-0">
                        @switch($corpusSubmission->conflict_resolution)
                            @case('accepted_variant')
                                <span class="inline-flex rounded-full
                                             bg-green-100 px-3 py-1.5
                                             text-xs font-bold uppercase
                                             tracking-wide text-green-800">
                                    Variante acceptée
                                </span>
                                @break

                            @case('rejected')
                                <span class="inline-flex rounded-full
                                             bg-red-100 px-3 py-1.5
                                             text-xs font-bold uppercase
                                             tracking-wide text-red-800">
                                    Conflit rejeté
                                </span>
                                @break

                            @default
                                <span class="inline-flex rounded-full
                                             bg-amber-100 px-3 py-1.5
                                             text-xs font-bold uppercase
                                             tracking-wide text-amber-800">
                                    Non résolu
                                </span>
                        @endswitch
                    </div>

                </div>

                <div class="mt-6 rounded-xl border border-orange-200
                            bg-white/80 p-5">

                    <h4 class="font-semibold text-slate-900">
                        Traductions officielles déjà présentes pour cette source
                    </h4>

                    @if ($officialTranslations->isNotEmpty())

                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                            ID
                                        </th>
                                        <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                            Source
                                        </th>
                                        <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                            Traduction française
                                        </th>
                                        <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                            Domaine
                                        </th>
                                        <th class="px-4 py-3 text-left font-semibold text-slate-600">
                                            Registre
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($officialTranslations as $entry)
                                        <tr>
                                            <td class="px-4 py-3 text-slate-500">
                                                #{{ $entry->id }}
                                            </td>
                                            <td class="px-4 py-3 font-medium text-slate-900">
                                                {{ $entry->ar_td_latin }}
                                            </td>
                                            <td class="px-4 py-3 font-semibold text-slate-900">
                                                {{ $entry->fr }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-600">
                                                {{ $entry->domain ?: '—' }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-600">
                                                {{ $entry->register ?: '—' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    @else

                        <p class="mt-3 text-sm leading-6 text-slate-600">
                            Aucune traduction officielle correspondante n'a été
                            retrouvée au moment de l'affichage. Le conflit peut
                            provenir d'une autre proposition de la zone de collecte.
                        </p>

                    @endif

                </div>

                @if ($corpusSubmission->isConflictResolved())

                    <div class="mt-5 rounded-xl border border-slate-200
                                bg-white/80 p-5">

                        <h4 class="font-semibold text-slate-900">
                            Traçabilité de la décision
                        </h4>

                        <dl class="mt-4 grid gap-4 sm:grid-cols-3">

                            <div>
                                <dt class="text-xs font-semibold uppercase
                                           tracking-wide text-slate-500">
                                    Décision
                                </dt>
                                <dd class="mt-1 font-semibold text-slate-900">
                                    {{ $corpusSubmission->conflict_resolution }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase
                                           tracking-wide text-slate-500">
                                    Expert
                                </dt>
                                <dd class="mt-1 font-semibold text-slate-900">
                                    {{ $corpusSubmission->conflictResolvedBy?->name
                                        ?: 'Non renseigné' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase
                                           tracking-wide text-slate-500">
                                    Date
                                </dt>
                                <dd class="mt-1 font-semibold text-slate-900">
                                    {{ $corpusSubmission->conflict_resolved_at
                                        ? $corpusSubmission->conflict_resolved_at->format('d/m/Y H:i')
                                        : 'Non renseignée' }}
                                </dd>
                            </div>

                        </dl>

                        @if ($corpusSubmission->conflict_resolution_reason)
                            <div class="mt-4 border-t border-slate-200 pt-4">
                                <p class="text-xs font-semibold uppercase
                                          tracking-wide text-slate-500">
                                    Justification scientifique
                                </p>
                                <p class="mt-2 whitespace-pre-line text-sm
                                          leading-6 text-slate-700">
                                    {{ $corpusSubmission->conflict_resolution_reason }}
                                </p>
                            </div>
                        @endif

                    </div>

                @endif

                @if ($corpusSubmission->status !== 'imported')

                    @if ($corpusSubmission->hasUnresolvedConflict())

                        <div class="mt-5 grid gap-5 lg:grid-cols-2">

                            <div class="rounded-xl border border-green-200
                                        bg-green-50 p-5">

                                <h4 class="font-semibold text-green-900">
                                    Conserver comme variante
                                </h4>

                                <p class="mt-2 text-sm leading-6 text-green-700">
                                    Utilisez cette décision uniquement si
                                    l'expertise linguistique confirme que les
                                    deux traductions sont légitimes.
                                </p>

                                <form
                                    method="POST"
                                    action="{{ route(
                                        'corpus-submissions.conflict.accept-variant',
                                        $corpusSubmission
                                    ) }}"
                                    class="mt-4 space-y-4"
                                >
                                    @csrf

                                    <textarea
                                        name="conflict_resolution_reason"
                                        rows="4"
                                        required
                                        maxlength="3000"
                                        placeholder="Justification linguistique de la variante..."
                                        class="block w-full rounded-xl border-slate-300
                                               shadow-sm focus:border-green-500
                                               focus:ring-green-500"
                                    >{{ old(
                                        'conflict_resolution_reason',
                                        'Variante de traduction attestée ; « '
                                        . $corpusSubmission->target_fr
                                        . ' » est retenu comme traduction contextuelle légitime de cette source.'
                                    ) }}</textarea>

                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center
                                               rounded-xl bg-green-600 px-5 py-2.5
                                               text-sm font-semibold text-white
                                               transition hover:bg-green-700"
                                        onclick="return confirm(
                                            'Confirmer cette traduction comme variante linguistique légitime ?'
                                        )"
                                    >
                                        Conserver comme variante
                                    </button>
                                </form>

                            </div>

                            <div class="rounded-xl border border-red-200
                                        bg-red-50 p-5">

                                <h4 class="font-semibold text-red-900">
                                    Rejeter le conflit
                                </h4>

                                <p class="mt-2 text-sm leading-6 text-red-700">
                                    Cette décision indique que la nouvelle
                                    traduction ne doit pas être retenue comme
                                    variante légitime.
                                </p>

                                <form
                                    method="POST"
                                    action="{{ route(
                                        'corpus-submissions.conflict.reject',
                                        $corpusSubmission
                                    ) }}"
                                    class="mt-4 space-y-4"
                                >
                                    @csrf

                                    <textarea
                                        name="conflict_resolution_reason"
                                        rows="4"
                                        required
                                        maxlength="3000"
                                        placeholder="Justification du rejet du conflit..."
                                        class="block w-full rounded-xl border-slate-300
                                               shadow-sm focus:border-red-500
                                               focus:ring-red-500"
                                    >{{ old('conflict_resolution_reason') }}</textarea>

                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center
                                               rounded-xl bg-red-600 px-5 py-2.5
                                               text-sm font-semibold text-white
                                               transition hover:bg-red-700"
                                        onclick="return confirm(
                                            'Confirmer le rejet de cette variante ?'
                                        )"
                                    >
                                        Rejeter le conflit
                                    </button>
                                </form>

                            </div>

                        </div>

                    @else

                        <div class="mt-5">
                            <form
                                method="POST"
                                action="{{ route(
                                    'corpus-submissions.conflict.reset',
                                    $corpusSubmission
                                ) }}"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    class="inline-flex items-center justify-center
                                           rounded-xl border border-slate-300
                                           bg-white px-5 py-2.5
                                           text-sm font-semibold text-slate-700
                                           transition hover:bg-slate-100"
                                    onclick="return confirm(
                                        'Réinitialiser la décision sur ce conflit ?'
                                    )"
                                >
                                    Réinitialiser la décision
                                </button>
                            </form>
                        </div>

                    @endif

                @endif

            </div>

        @endif


        {{-- ============================================================
             ALERTES QUALITÉ
        ============================================================ --}}
        @if (
            $corpusSubmission->duplicate_exact
            || $corpusSubmission->source_conflict
        )

            <div class="rounded-2xl border border-amber-200
                        bg-amber-50 p-5">

                <h3 class="font-semibold text-amber-900">
                    Vérification linguistique requise
                </h3>

                <div class="mt-3 space-y-2 text-sm text-amber-800">

                    @if ($corpusSubmission->duplicate_exact)

                        <p>
                            • KÉLOU a détecté un doublon exact.
                            Cette proposition ne peut pas être validée
                            dans son état actuel.
                        </p>

                    @endif


                    @if ($corpusSubmission->source_conflict)

                        @if ($corpusSubmission->hasAcceptedVariant())
                            <p>
                                • Le conflit a été examiné et accepté comme
                                variante linguistique légitime. Le signal de
                                conflit reste conservé pour la traçabilité.
                            </p>
                        @elseif ($corpusSubmission->hasRejectedConflict())
                            <p>
                                • Le conflit a été examiné et rejeté. Cette
                                proposition ne peut pas être validée dans cet état.
                            </p>
                        @else
                            <p>
                                • Cette source possède déjà une autre
                                traduction. Une décision linguistique est
                                nécessaire avant validation.
                            </p>
                        @endif

                    @endif

                </div>

            </div>

        @endif


        {{-- ============================================================
             MOTIF DU REJET
        ============================================================ --}}
        @if (
            $corpusSubmission->status === 'rejected'
            && $corpusSubmission->rejection_reason
        )

            <div class="rounded-2xl border border-red-200
                        bg-red-50 p-5">

                <h3 class="font-semibold text-red-900">
                    Motif du rejet
                </h3>

                <p class="mt-2 whitespace-pre-line text-sm
                          leading-6 text-red-700">
                    {{ $corpusSubmission->rejection_reason }}
                </p>

            </div>

        @endif


        {{-- ============================================================
             DÉCISION SCIENTIFIQUE
        ============================================================ --}}
        @if ($corpusSubmission->status !== 'imported')

            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <div>

                    <h3 class="text-lg font-bold text-slate-900">
                        Décision scientifique
                    </h3>

                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        Une proposition validée reste dans la zone de
                        collecte jusqu'à son import explicite dans le
                        corpus officiel.
                    </p>

                </div>


                {{-- ====================================================
                     VALIDATION
                ==================================================== --}}
                @if (
                    $corpusSubmission->status !== 'validated'
                    && ! $corpusSubmission->duplicate_exact
                    && (
                        ! $corpusSubmission->source_conflict
                        || (
                            $corpusSubmission->hasAcceptedVariant()
                            && $corpusSubmission->hasCompleteConflictResolutionTrace()
                        )
                    )
                )

                    <div class="mt-6 rounded-xl border border-green-200
                                bg-green-50 p-4">

                        <h4 class="font-semibold text-green-900">
                            Valider cette proposition
                        </h4>

                        <p class="mt-1 text-sm text-green-700">
                            Confirme que la paire linguistique a été
                            examinée et jugée acceptable.
                        </p>

                        <form
                            method="POST"
                            action="{{ route(
                                'corpus-submissions.validate',
                                $corpusSubmission
                            ) }}"
                            class="mt-4"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center
                                       rounded-xl bg-green-600 px-5 py-2.5
                                       text-sm font-semibold text-white
                                       transition hover:bg-green-700"
                                onclick="return confirm(
                                    'Confirmer la validation de cette proposition ?'
                                )"
                            >
                                Valider la proposition
                            </button>

                        </form>

                    </div>

                @endif


                {{-- ====================================================
                     REJET
                ==================================================== --}}
                @if ($corpusSubmission->status !== 'rejected')

                    <div class="mt-5 rounded-xl border border-red-200
                                bg-red-50 p-4">

                        <h4 class="font-semibold text-red-900">
                            Rejeter cette proposition
                        </h4>

                        <p class="mt-1 text-sm text-red-700">
                            Le motif est obligatoire afin de conserver
                            une trace scientifique de la décision.
                        </p>

                        <form
                            method="POST"
                            action="{{ route(
                                'corpus-submissions.reject',
                                $corpusSubmission
                            ) }}"
                            class="mt-4 space-y-4"
                        >
                            @csrf

                            <div>

                                <label
                                    for="rejection_reason"
                                    class="block text-sm font-semibold
                                           text-slate-700"
                                >
                                    Motif du rejet
                                </label>

                                <textarea
                                    id="rejection_reason"
                                    name="rejection_reason"
                                    rows="4"
                                    required
                                    maxlength="2000"
                                    placeholder="Ex. traduction incorrecte, forme source ambiguë, erreur linguistique..."
                                    class="mt-2 block w-full rounded-xl
                                           border-slate-300 shadow-sm
                                           focus:border-red-500
                                           focus:ring-red-500"
                                >{{ old('rejection_reason') }}</textarea>

                            </div>

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center
                                       rounded-xl bg-red-600 px-5 py-2.5
                                       text-sm font-semibold text-white
                                       transition hover:bg-red-700"
                                onclick="return confirm(
                                    'Confirmer le rejet de cette proposition ?'
                                )"
                            >
                                Rejeter la proposition
                            </button>

                        </form>

                    </div>

                @endif


                {{-- ====================================================
                     REMISE EN ATTENTE
                ==================================================== --}}
                @if (
                    $corpusSubmission->status === 'validated'
                    || $corpusSubmission->status === 'rejected'
                )

                    <div class="mt-5 rounded-xl border border-slate-200
                                bg-slate-50 p-4">

                        <h4 class="font-semibold text-slate-900">
                            Réexaminer cette proposition
                        </h4>

                        <p class="mt-1 text-sm text-slate-600">
                            Remet la proposition dans la file
                            d'attente et annule la décision précédente.
                        </p>

                        <form
                            method="POST"
                            action="{{ route(
                                'corpus-submissions.pending',
                                $corpusSubmission
                            ) }}"
                            class="mt-4"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center
                                       rounded-xl border border-slate-300
                                       bg-white px-5 py-2.5
                                       text-sm font-semibold text-slate-700
                                       transition hover:bg-slate-100"
                                onclick="return confirm(
                                    'Remettre cette proposition en attente ?'
                                )"
                            >
                                Remettre en attente
                            </button>

                        </form>

                    </div>

                @endif

            </div>

        @else

            {{-- ========================================================
                 PROPOSITION DÉJÀ IMPORTÉE
            ======================================================== --}}
            <div class="rounded-2xl border border-blue-200
                        bg-blue-50 p-5">

                <h3 class="font-semibold text-blue-900">
                    Proposition déjà importée
                </h3>

                <p class="mt-2 text-sm leading-6 text-blue-700">
                    Cette donnée a déjà été transférée vers le corpus
                    officiel. Les actions de validation, rejet et remise
                    en attente sont donc désactivées dans cet espace.
                </p>

            </div>

        @endif


        {{-- ============================================================
             IMPORT CONTRÔLÉ DANS LE CORPUS OFFICIEL
        ============================================================ --}}
        @if ($corpusSubmission->status === 'validated')

            <div class="rounded-2xl border border-blue-200
                        bg-blue-50 p-5">

                <div class="flex flex-col gap-5 lg:flex-row
                            lg:items-center lg:justify-between">

                    <div class="max-w-2xl">

                        <h3 class="font-semibold text-blue-900">
                            Intégration au corpus officiel
                        </h3>

                        @if ($canImport)

                            <p class="mt-2 text-sm leading-6 text-blue-700">
                                Cette proposition a été validée et satisfait
                                actuellement aux conditions d'intégration dans
                                le corpus officiel KÉLOU.
                            </p>

                            <div class="mt-4 rounded-xl border border-blue-200
                                        bg-white/70 p-4">

                                <p class="text-sm font-semibold text-blue-900">
                                    Contrôles avant import
                                </p>

                                <ul class="mt-3 space-y-2 text-sm text-blue-800">
                                    <li>✓ Proposition validée</li>
                                    <li>✓ Éligible à l'entraînement</li>
                                    <li>✓ Hors évaluation indépendante</li>
                                    <li>✓ Aucun doublon exact détecté</li>
                                    <li>✓ Aucun conflit linguistique non résolu</li>
                                </ul>

                            </div>

                        @else

                            <p class="mt-2 text-sm leading-6 text-blue-700">
                                Cette proposition est validée, mais elle ne
                                satisfait pas actuellement à toutes les
                                conditions permettant son intégration dans
                                le corpus officiel.
                            </p>

                        @endif

                    </div>


                    <div class="shrink-0">

                        @if ($canImport)

                            <form
                                method="POST"
                                action="{{ route(
                                    'corpus-submissions.import',
                                    $corpusSubmission
                                ) }}"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    class="inline-flex w-full items-center
                                           justify-center rounded-xl
                                           bg-blue-600 px-5 py-3
                                           text-sm font-semibold text-white
                                           shadow-sm transition
                                           hover:bg-blue-700
                                           focus:outline-none
                                           focus:ring-2
                                           focus:ring-blue-500
                                           focus:ring-offset-2"
                                    onclick="return confirm(
                                        'Confirmer l’import de cette proposition dans le corpus officiel KÉLOU ? Cette opération marquera la proposition comme importée.'
                                    )"
                                >
                                    Importer dans le corpus officiel
                                </button>

                            </form>

                        @else

                            <span class="inline-flex rounded-full
                                         bg-amber-100 px-3 py-1.5
                                         text-xs font-bold uppercase
                                         tracking-wide text-amber-800">
                                Import non autorisé
                            </span>

                        @endif

                    </div>

                </div>


                @if (! $canImport)

                    <div class="mt-5 rounded-xl border border-amber-200
                                bg-amber-50 p-4">

                        <h4 class="font-semibold text-amber-900">
                            Pourquoi l'import est-il bloqué ?
                        </h4>

                        <div class="mt-3 space-y-2 text-sm
                                    leading-6 text-amber-800">

                            @if ($corpusSubmission->is_independent_evaluation)

                                <p>
                                    • Cette donnée appartient à une évaluation
                                    indépendante. Son import dans les ressources
                                    d'entraînement est interdit afin d'éviter
                                    toute fuite de données expérimentales.
                                </p>

                            @endif


                            @if (! $corpusSubmission->eligible_for_training)

                                <p>
                                    • Cette proposition n'est pas éligible
                                    à l'entraînement.
                                </p>

                            @endif


                            @if ($corpusSubmission->duplicate_exact)

                                <p>
                                    • Un doublon exact a été détecté.
                                </p>

                            @endif


                            @if (
                                $corpusSubmission->source_conflict
                                && (
                                    ! $corpusSubmission->hasAcceptedVariant()
                                    || ! $corpusSubmission->hasCompleteConflictResolutionTrace()
                                )
                            )

                                <p>
                                    • Le conflit de traduction n'a pas encore
                                    été accepté comme variante avec une
                                    traçabilité complète.
                                </p>

                            @endif


                            @if (
                                ! $corpusSubmission->is_independent_evaluation
                                && $corpusSubmission->eligible_for_training
                                && ! $corpusSubmission->duplicate_exact
                                && (
                                    ! $corpusSubmission->source_conflict
                                    || (
                                        $corpusSubmission->hasAcceptedVariant()
                                        && $corpusSubmission->hasCompleteConflictResolutionTrace()
                                    )
                                )
                            )

                                <p>
                                    • Une autre règle d'intégrité du corpus
                                    empêche actuellement l'import. La paire
                                    peut notamment être déjà présente dans
                                    le corpus officiel.
                                </p>

                            @endif

                        </div>

                    </div>

                @endif

            </div>

        @endif


        {{-- ============================================================
             CONFIRMATION D'UNE IMPORTATION TERMINÉE
        ============================================================ --}}
        @if ($corpusSubmission->status === 'imported')

            <div class="rounded-2xl border border-emerald-200
                        bg-emerald-50 p-5">

                <div class="flex flex-col gap-4 sm:flex-row
                            sm:items-center sm:justify-between">

                    <div>

                        <h3 class="font-semibold text-emerald-900">
                            Intégration terminée
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-emerald-700">
                            Cette paire linguistique a été transférée dans
                            le corpus officiel KÉLOU. Elle n'est plus une
                            simple proposition de la zone de collecte.
                        </p>

                        <p class="mt-2 text-sm leading-6 text-emerald-700">
                            Son intégration ne modifie pas rétroactivement
                            les versions de datasets ou les expériences
                            scientifiques déjà gelées.
                        </p>

                    </div>

                    <span class="inline-flex shrink-0 rounded-full
                                 bg-emerald-100 px-3 py-1.5
                                 text-xs font-bold uppercase
                                 tracking-wide text-emerald-800">
                        Import effectué
                    </span>

                </div>

            </div>

        @endif

    </div>

</x-app-layout>

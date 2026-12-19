```blade
<aside class="flex h-full w-72 flex-col bg-gray-950 text-white">
{{-- KELOU-IDENTITE-VISUELLE --}}
<div style="padding:16px;text-align:center;">
    <img
        src="{{ asset('images/kelou-logo.svg') }}"
        alt="Logo KÉLOU"
        style="width:76px;height:76px;
               object-fit:contain;
               background:white;
               padding:6px;
               border-radius:12px;">
</div>


    {{-- ============================================================
         LOGO / IDENTITÉ
    ============================================================ --}}
    <div class="border-b border-gray-800 px-6 py-6">

        <h2 class="text-2xl font-black">
            KÉLOU
        </h2>

        <p class="mt-1 text-xs text-gray-400">
            Translation Research Platform
        </p>

    </div>


    {{-- ============================================================
         NAVIGATION PRINCIPALE
    ============================================================ --}}
    <nav class="flex-1 space-y-2 overflow-y-auto px-4 py-6">


        {{-- Tableau de bord --}}
        <a
            href="{{ route('dashboard') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('dashboard')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Tableau de bord
        </a>


        {{-- Corpus --}}
        <a
            href="{{ route('corpus.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('corpus.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Corpus
        </a>


        {{-- Validation scientifique --}}
        <a
            href="{{ route('validation.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('validation.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Validation
        </a>


        {{-- Renforcement / enrichissement du corpus --}}
        <a
            href="{{ route('enrichment.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('enrichment.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Renforcement corpus
        </a>


        {{-- ============================================================
             ALIMENTATION GRAPHIQUE DU CORPUS
        ============================================================ --}}
        <a
            href="{{ route('corpus-submissions.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('corpus-submissions.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Alimentation corpus
        </a>


        {{-- Statistiques --}}
        <a
            href="{{ route('statistics.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('statistics.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Statistiques
        </a>


        {{-- Préparation Machine Learning --}}
        <a
            href="{{ route('datasets.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('datasets.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Préparation ML
        </a>


        {{-- Prétraitement NLP --}}
        <a
            href="{{ route('preprocessing.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('preprocessing.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Prétraitement NLP
        </a>


        {{-- ============================================================
             SÉPARATEUR
        ============================================================ --}}
        <div class="my-4 border-t border-gray-800"></div>


        {{-- ============================================================
             INTELLIGENCE ARTIFICIELLE
        ============================================================ --}}
        <p class="px-4 pb-1 text-xs font-bold uppercase
                  tracking-wider text-gray-500">
            Intelligence artificielle
        </p>


        {{-- ============================================================
             TRADUCTION
        ============================================================ --}}
        <a
            href="{{ route('translate.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('translate.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Traduction
        </a>


        {{-- ============================================================
             ÉVALUATION SCIENTIFIQUE
             Campagnes expérimentales classiques
        ============================================================ --}}
        <a
            href="{{ route('campaigns.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{
                        request()->routeIs('campaigns.*')
                        || request()->routeIs('models.comparison')
                            ? 'bg-blue-600 font-semibold text-white'
                            : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Évaluation
        </a>


        {{-- ============================================================
             CAMPAGNES HYBRIDES KÉLOU
             Transformer + lexiques H1, H2, H3 et H4
        ============================================================ --}}
        <a
            href="{{ route('hybrid-campaigns.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{
                        request()->routeIs('hybrid-campaigns.*')
                            ? 'bg-blue-600 font-semibold text-white'
                            : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Campagnes hybrides
        </a>


        {{-- ============================================================
             MODÈLES
        ============================================================ --}}
        <a
            href="{{ route('models.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{
                        request()->routeIs('models.*')
                        && ! request()->routeIs('models.comparison')
                            ? 'bg-blue-600 font-semibold text-white'
                            : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Modèles
        </a>


        {{-- ============================================================
             SÉPARATEUR
        ============================================================ --}}
        <div class="my-4 border-t border-gray-800"></div>


        {{-- ============================================================
             PARAMÈTRES KÉLOU
        ============================================================ --}}
        <a
            href="{{ route('settings.index') }}"
            class="block rounded-xl px-4 py-3 text-sm transition
                   {{ request()->routeIs('settings.*')
                        ? 'bg-blue-600 font-semibold text-white'
                        : 'text-gray-300 hover:bg-gray-800 hover:text-white'
                   }}"
        >
            Paramètres
        </a>

    </nav>


    {{-- ============================================================
         PIED DE LA SIDEBAR
    ============================================================ --}}
    <div class="border-t border-gray-800 px-6 py-4">

        <p class="text-xs text-gray-500">
            KÉLOU v1.0 — Master
        </p>

    </div>

</aside>

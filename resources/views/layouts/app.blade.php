<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'KÉLOU') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased bg-slate-100">

<div
    x-data="{ sidebarOpen: false, profileOpen: false }"
    class="min-h-screen"
>

    {{-- Sidebar Desktop --}}
    <div class="hidden lg:fixed lg:inset-y-0 lg:flex lg:w-72 lg:flex-col">
        @include('layouts.partials.sidebar')
    </div>


    {{-- Sidebar Mobile --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        class="relative z-50 lg:hidden"
    >

        {{-- Fond sombre --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            class="fixed inset-0 bg-slate-900/70"
            @click="sidebarOpen = false"
        ></div>

        <div class="fixed inset-0 flex">

            <div
                x-show="sidebarOpen"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="relative flex w-72 max-w-xs flex-1"
            >

                @include('layouts.partials.sidebar')

            </div>

        </div>
    </div>


    {{-- Partie principale --}}
    <div class="lg:pl-72">

        {{-- Barre supérieure --}}
        <header
            class="sticky top-0 z-40 flex h-20 items-center
                   justify-between border-b border-slate-200
                   bg-white px-4 shadow-sm sm:px-6 lg:px-8"
        >

            <div class="flex items-center gap-4">

                {{-- Bouton mobile --}}
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="rounded-lg p-2 text-slate-600
                           hover:bg-slate-100 lg:hidden"
                >
                    <svg
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16"
                        />
                    </svg>
                </button>

                <div>
                    <h1 class="text-lg font-bold text-slate-900">
                        KÉLOU Platform
                    </h1>

                    <p class="hidden text-sm text-slate-500 sm:block">
                        Corpus arabe tchadien romanisé–français
                    </p>
                </div>

            </div>


            {{-- Profil --}}
            <div class="relative">

                <button
                    type="button"
                    @click="profileOpen = !profileOpen"
                    class="flex items-center gap-3 rounded-xl
                           px-3 py-2 hover:bg-slate-100"
                >

                    <div
                        class="flex h-10 w-10 items-center
                               justify-center rounded-full
                               bg-blue-700 font-bold text-white"
                    >
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="hidden text-left md:block">

                        <p class="text-sm font-semibold text-slate-800">
                            {{ auth()->user()->name }}
                        </p>

                        <p class="text-xs text-slate-500">
                            {{ auth()->user()->role ?? 'Chercheur' }}
                        </p>

                    </div>

                    <svg
                        class="h-4 w-4 text-slate-500"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M19 9l-7 7-7-7"
                        />
                    </svg>

                </button>


                <div
                    x-show="profileOpen"
                    x-cloak
                    @click.outside="profileOpen = false"
                    class="absolute right-0 mt-2 w-56 rounded-xl
                           border border-slate-200 bg-white
                           py-2 shadow-xl"
                >

                    <a
                        href="{{ route('profile.edit') }}"
                        class="block px-4 py-2 text-sm text-slate-700
                               hover:bg-slate-100"
                    >
                        Mon profil
                    </a>

                    <div class="my-1 border-t border-slate-100"></div>

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="block w-full px-4 py-2
                                   text-left text-sm text-red-600
                                   hover:bg-red-50"
                        >
                            Déconnexion
                        </button>

                    </form>

                </div>

            </div>

        </header>


        {{-- Contenu --}}
        <main class="p-4 sm:p-6 lg:p-8">

            {{ $slot }}

        </main>


        {{-- Footer --}}
        <footer
            class="border-t border-slate-200 bg-white
                   px-6 py-4 text-center text-sm text-slate-500"
        >
            KÉLOU Platform —
            Corpus arabe tchadien romanisé–français
        </footer>

    </div>

</div>

</body>
</html>
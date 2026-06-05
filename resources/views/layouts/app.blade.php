<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-gray-100">
    <header class="bg-white shadow-sm">
        <div class="max-w-4xl mx-auto px-4 py-3">
            {{-- Desktop nav --}}
            <nav class="flex items-center justify-between" aria-label="Navegação principal">
                <a href="{{ route('ponto') }}" class="text-lg font-semibold text-gray-900">{{ config('app.name') }}</a>

                {{-- Desktop links --}}
                <div class="hidden md:flex items-center gap-4">
                    <span class="text-sm text-gray-700">Olá, {{ auth()->user()->name }}</span>
                    <a href="{{ route('relatorio') }}" class="text-sm text-gray-600 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-amber-500 rounded px-2 py-1" style="min-height: 44px; display: inline-flex; align-items: center;">
                        Relatórios
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm text-gray-600 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-amber-500 rounded px-2 py-1" style="min-height: 44px;">
                            Sair
                        </button>
                    </form>
                </div>

                {{-- Mobile menu toggle --}}
                <button
                    type="button"
                    class="md:hidden p-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-amber-500"
                    style="min-height: 44px; min-width: 44px;"
                    aria-label="Abrir menu"
                    aria-expanded="false"
                    onclick="const menu = document.getElementById('mobile-menu'); const open = menu.classList.toggle('hidden'); this.setAttribute('aria-expanded', !open);"
                >
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
            </nav>

            {{-- Mobile menu --}}
            <div id="mobile-menu" class="hidden md:hidden mt-3 pt-3 border-t border-gray-200 space-y-1">
                <span class="block px-2 py-2 text-sm text-gray-700">Olá, {{ auth()->user()->name }}</span>
                <a href="{{ route('relatorio') }}" class="block px-2 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded" style="min-height: 44px; display: flex; align-items: center;">
                    Relatório
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-2 py-2 text-sm text-gray-600 hover:text-gray-900 hover:bg-gray-50 rounded" style="min-height: 44px;">
                        Sair
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-6">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>

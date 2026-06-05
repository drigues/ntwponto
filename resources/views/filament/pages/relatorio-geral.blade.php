<x-filament-panels::page>
    <div class="space-y-8">

        {{-- Filtros --}}
        <x-filament::section>
            <form wire:submit="filtrar">
                {{ $this->filterForm }}
                <div class="mt-6 flex items-center justify-end gap-3">
                    <a href="{{ route('relatorio.pdf', ['de' => $de, 'ate' => $ate, 'tipo' => 'geral']) }}"
                       target="_blank"
                       class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-orange-500/20">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        Exportar PDF
                    </a>
                    <x-filament::button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="filtrar"
                    >
                        <span wire:loading.remove wire:target="filtrar">Filtrar período</span>
                        <span wire:loading wire:target="filtrar">
                            <x-filament::loading-indicator class="h-4 w-4 inline-block mr-1" />
                            A filtrar…
                        </span>
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Resultados --}}
        <div wire:loading.class="opacity-50 pointer-events-none" wire:target="filtrar" class="transition-opacity duration-200 space-y-6">

            @if(! $temDados)
                {{-- Empty state --}}
                <x-filament::section>
                    <div class="text-center py-12 px-6">
                        <x-heroicon-o-calendar class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" />
                        <h3 class="mt-3 text-sm font-semibold text-gray-900 dark:text-gray-100">Sem marcações neste período</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Altera as datas ou os funcionários seleccionados.</p>
                    </div>
                </x-filament::section>
            @else
                {{-- Tabela via Filament Table Builder --}}
                {{ $this->table }}

                {{-- Totais --}}
                <x-filament::section>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-600 dark:text-gray-400">
                        <span><strong class="text-gray-900 dark:text-white">{{ $totalFuncionarios }}</strong> {{ $totalFuncionarios === 1 ? 'funcionário' : 'funcionários' }}</span>
                        <span class="text-gray-300 dark:text-gray-600">&middot;</span>
                        <span><strong class="text-gray-900 dark:text-white">{{ $totalDias }}</strong> dias trabalhados</span>
                        <span class="text-gray-300 dark:text-gray-600">&middot;</span>
                        <span><strong class="text-gray-900 dark:text-white">{{ $totalHorasFormatado }}</strong> total</span>
                    </div>
                </x-filament::section>
            @endif

        </div>

    </div>
</x-filament-panels::page>

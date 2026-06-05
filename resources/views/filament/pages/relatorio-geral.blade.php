<x-filament-panels::page>
    <div class="space-y-8">

        {{-- Filtros --}}
        <x-filament::section>
            <form wire:submit="filtrar">
                {{ $this->filterForm }}
                <div class="mt-6 flex justify-end">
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

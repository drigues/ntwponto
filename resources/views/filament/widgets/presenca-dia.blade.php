@php
    $data = $this->getData();
    $presentes = $data['presentes'];
    $ausentes = $data['ausentes'];
    $hoje = $data['hoje'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Presença de hoje — {{ \Carbon\Carbon::parse($hoje)->translatedFormat('l, d/m/Y') }}
        </x-slot>

        {{-- Presentes --}}
        <div class="space-y-3">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                Presentes ({{ $presentes->count() }})
            </h3>

            @if($presentes->isEmpty())
                <p class="text-sm text-gray-500">Nenhum funcionário presente.</p>
            @else
                <div class="divide-y divide-gray-100">
                    @foreach($presentes as $item)
                        <div class="flex items-center justify-between py-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-orange-100 text-sm font-semibold text-orange-700">
                                    {{ mb_substr($item['user']->name, 0, 1) }}
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ $item['user']->name }}
                                        @if($item['user']->cargo)
                                            <span class="font-normal text-gray-400">· {{ $item['user']->cargo }}</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        Entrada: {{ $item['entrada'] }}
                                    </p>
                                </div>
                            </div>

                            @if($item['status'] === 'Dia concluído')
                                <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                    Dia concluído
                                </span>
                            @elseif($item['status'] === 'Em pausa')
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Em pausa
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-blue-500 motion-safe:animate-pulse"></span>
                                    A trabalhar
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Ausentes --}}
        @if($ausentes->isNotEmpty())
            <div class="mt-6 border-t border-gray-100 pt-4">
                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Ausentes ({{ $ausentes->count() }})
                </h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($ausentes as $user)
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                            {{ $user->name }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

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

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            {{-- Presentes --}}
            <div>
                <h3 class="mb-3 text-sm font-semibold text-green-700">
                    Presentes ({{ $presentes->count() }})
                </h3>

                @if($presentes->isEmpty())
                    <p class="text-sm text-gray-500">Nenhum funcionário deu entrada hoje.</p>
                @else
                    <div class="space-y-3">
                        @foreach($presentes as $item)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ $item['user']->name }}</p>
                                        @if($item['user']->cargo)
                                            <p class="text-xs text-gray-500">{{ $item['user']->cargo }}</p>
                                        @endif
                                    </div>
                                    <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium
                                        @if($item['status'] === 'A trabalhar') bg-green-100 text-green-700
                                        @elseif($item['status'] === 'Em pausa') bg-amber-100 text-amber-700
                                        @else bg-blue-100 text-blue-700
                                        @endif
                                    ">
                                        {{ $item['status'] }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Entrada: {{ $item['entrada'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Ausentes --}}
            <div>
                <h3 class="mb-3 text-sm font-semibold text-amber-700">
                    Ausentes ({{ $ausentes->count() }})
                </h3>

                @if($ausentes->isEmpty())
                    <p class="text-sm text-gray-500">Todos os funcionários deram entrada.</p>
                @else
                    <div class="space-y-3">
                        @foreach($ausentes as $user)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                                <p class="text-sm font-medium text-gray-900">{{ $user->name }}</p>
                                @if($user->cargo)
                                    <p class="text-xs text-gray-500">{{ $user->cargo }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

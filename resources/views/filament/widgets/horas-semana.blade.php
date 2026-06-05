@php
    $data = $this->getData();
    $funcionarios = $data['funcionarios'];
    $diasSemana = $data['diasSemana'];
    $semanaLabel = $data['semanaLabel'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ $semanaLabel }}
        </x-slot>

        @if($funcionarios->isEmpty())
            <p class="text-sm text-gray-500">Sem marcações esta semana.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="py-2 pr-4 text-left font-medium text-gray-700" scope="col">Funcionário</th>
                            @foreach($diasSemana as $dia)
                                <th class="px-2 py-2 text-center font-medium text-gray-700" scope="col">{{ $dia['label'] }}</th>
                            @endforeach
                            <th class="py-2 pl-4 text-right font-medium text-gray-700" scope="col">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($funcionarios as $row)
                            <tr>
                                <td class="py-2 pr-4 font-medium text-gray-900">{{ $row['user']->name }}</td>
                                @foreach($row['dias'] as $diaSeconds)
                                    <td class="px-2 py-2 text-center text-gray-600">
                                        @if($diaSeconds === null)
                                            <span class="text-gray-300">—</span>
                                        @else
                                            {{ \App\Filament\Widgets\HorasSemanaWidget::formatSeconds($diaSeconds) }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="py-2 pl-4 text-right font-semibold text-gray-900">
                                    {{ \App\Filament\Widgets\HorasSemanaWidget::formatSeconds($row['totalSeconds']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

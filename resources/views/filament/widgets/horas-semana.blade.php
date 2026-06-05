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
                            <th class="whitespace-nowrap px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500" scope="col">
                                Funcionário
                            </th>
                            @foreach($diasSemana as $dia)
                                <th class="whitespace-nowrap px-2 py-3 text-center text-xs font-semibold uppercase tracking-wide {{ $dia['isToday'] ? 'text-orange-600' : 'text-gray-500' }}" scope="col">
                                    {{ $dia['label'] }}
                                    <span class="block text-[10px] font-normal normal-case text-gray-400">
                                        {{ $dia['shortDate'] }}
                                    </span>
                                </th>
                            @endforeach
                            <th class="whitespace-nowrap bg-gray-50 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-900" scope="col">
                                Total
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($funcionarios as $row)
                            <tr class="transition-colors hover:bg-gray-50">
                                <td class="whitespace-nowrap px-3 py-3">
                                    <span class="block max-w-[200px] truncate font-medium text-gray-900" title="{{ $row['user']->name }}">
                                        {{ $row['user']->name }}
                                    </span>
                                </td>
                                @foreach($row['dias'] as $index => $diaSeconds)
                                    <td class="whitespace-nowrap px-2 py-3 text-center {{ $diasSemana[$index]['isToday'] ? 'bg-orange-50/50' : '' }}">
                                        @if($diaSeconds === null)
                                            <span class="text-gray-300">—</span>
                                        @else
                                            <span class="text-xs font-medium text-gray-900">
                                                {{ \App\Filament\Widgets\HorasSemanaWidget::formatSeconds($diaSeconds) }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="whitespace-nowrap bg-gray-50 px-3 py-3 text-center">
                                    <span class="text-xs font-semibold text-gray-900">
                                        {{ \App\Filament\Widgets\HorasSemanaWidget::formatSeconds($row['totalSeconds']) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

<div>
    @if($isAdminViewingOther)
        <a href="/admin/relatorios-geral"
           class="text-sm text-orange-600 hover:text-orange-800 inline-flex items-center gap-1 mb-4">
            &larr; Voltar ao relatório geral
        </a>
    @endif

    <div class="mb-6">
        <h2 class="text-xl font-semibold text-gray-900">Relatórios de {{ $targetUser->name }}</h2>
    </div>

    {{-- Filtros --}}
    <form wire:submit="filtrar" class="mb-6 flex flex-wrap gap-4 items-end">
        <div>
            <label for="de" class="block text-sm font-medium text-gray-700 mb-1">De</label>
            <input type="date" id="de" wire:model="de"
                   class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-gray-900 text-base focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none">
        </div>
        <div>
            <label for="ate" class="block text-sm font-medium text-gray-700 mb-1">Até</label>
            <input type="date" id="ate" wire:model="ate"
                   class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-gray-900 text-base focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none">
        </div>
        <button type="submit" class="inline-flex items-center px-4 py-2.5 bg-amber-600 text-white text-base font-medium rounded-lg hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500" style="min-height: 44px;">
            Filtrar
        </button>
        <a href="{{ route('relatorio.pdf', ['de' => $de, 'ate' => $ate, 'userId' => $userId]) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors focus:outline-none focus:ring-2 focus:ring-orange-500/20"
           style="min-height: 44px;">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            Exportar PDF
        </a>
    </form>

    {{-- Totais --}}
    @if($relatorio->diasTrabalhados > 0)
        <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-500">Dias trabalhados</p>
                <p class="text-2xl font-bold text-gray-900">{{ $relatorio->diasTrabalhados }} dias</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-500">Total de horas</p>
                <p class="text-2xl font-bold text-gray-900">{{ $relatorio->totalFormatado() }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-sm text-gray-500">Média diária</p>
                <p class="text-2xl font-bold text-gray-900">{{ $relatorio->mediaFormatada() }}</p>
            </div>
        </div>
    @endif

    {{-- Dias --}}
    @if($relatorio->dias->isEmpty())
        <div class="text-center py-12 bg-white rounded-lg shadow">
            <p class="text-lg font-medium text-gray-900">Sem marcações neste período</p>
            <p class="mt-1 text-sm text-gray-500">Ajusta as datas ou verifica se existem marcações registadas.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($relatorio->dias as $dia)
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-medium text-gray-900">
                            {{ \Carbon\Carbon::parse($dia->data)->translatedFormat('d/m/Y — l') }}
                        </h3>
                        <div class="flex items-center gap-2">
                            @if($dia->editado)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Editado</span>
                            @endif
                            @if($dia->inconsistencia)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">Inconsistência</span>
                            @endif
                            @if($dia->emCurso)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Em curso</span>
                            @endif
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500">
                                    <th class="pb-2 pr-4" scope="col">Tipo</th>
                                    <th class="pb-2 pr-4" scope="col">Hora</th>
                                    <th class="pb-2" scope="col">GPS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dia->marcacoes as $marcacao)
                                    <tr>
                                        <td class="py-1 pr-4 text-gray-900">
                                            {{ match($marcacao->tipo) {
                                                \App\Enums\TipoMarcacao::Entrada => 'Entrada',
                                                \App\Enums\TipoMarcacao::InicioPausa => 'Início pausa',
                                                \App\Enums\TipoMarcacao::FimPausa => 'Fim pausa',
                                                \App\Enums\TipoMarcacao::Saida => 'Saída',
                                            } }}
                                        </td>
                                        <td class="py-1 pr-4 text-gray-900">{{ $marcacao->data_hora->timezone('America/Fortaleza')->format('H:i') }}</td>
                                        <td class="py-1 text-gray-500">
                                            @if($marcacao->gps_indisponivel)
                                                <span class="text-gray-400">Indisponível</span>
                                            @else
                                                <span class="text-green-600">Capturado</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @php
                        $saida = $dia->marcacoes->firstWhere('tipo', \App\Enums\TipoMarcacao::Saida);
                        $isSaidaHoje = $saida && $saida->data_civil === $hoje;
                    @endphp

                    {{-- Detalhes --}}
                    @if($saida && $saida->detalhes)
                        <div class="mt-3 pt-3 border-t border-gray-100">
                            <p class="text-sm font-medium text-gray-500 mb-1">Detalhes</p>
                            <p class="text-sm text-gray-900">{{ $saida->detalhes }}</p>

                            @if($isSaidaHoje)
                                <div class="mt-2 flex flex-wrap gap-2" x-data="{ editando: false, confirmarEliminar: false }">
                                    {{-- Edit mode --}}
                                    <template x-if="editando">
                                        <div class="w-full" x-data="{ texto: @js($saida->detalhes) }">
                                            <textarea
                                                x-model="texto"
                                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-gray-900 text-base focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 focus:outline-none"
                                                rows="3"
                                                maxlength="2000"
                                            ></textarea>
                                            <p class="text-xs text-gray-400 mt-1" x-text="texto.length + ' / 2000'"></p>
                                            @error('detalhesEditados')
                                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                            @enderror
                                            <div class="flex gap-2 mt-2">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-amber-600 text-white text-sm font-medium rounded-lg hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                    style="min-height: 44px;"
                                                    wire:loading.attr="disabled"
                                                    wire:target="guardarDetalhes"
                                                    @click="$wire.guardarDetalhes({{ $saida->id }}, texto).then(() => { editando = false })"
                                                >
                                                    <span wire:loading.remove wire:target="guardarDetalhes">Guardar detalhes</span>
                                                    <span wire:loading wire:target="guardarDetalhes">A guardar…</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                    style="min-height: 44px;"
                                                    @click="editando = false"
                                                >
                                                    Cancelar
                                                </button>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Normal mode buttons --}}
                                    <template x-if="!editando && !confirmarEliminar">
                                        <div class="flex gap-2">
                                            <button
                                                type="button"
                                                class="inline-flex items-center px-3 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                style="min-height: 44px;"
                                                @click="editando = true"
                                            >
                                                Editar detalhes
                                            </button>
                                            <button
                                                type="button"
                                                class="inline-flex items-center px-3 py-2 bg-white text-red-600 text-sm font-medium rounded-lg border border-gray-300 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500"
                                                style="min-height: 44px;"
                                                @click="confirmarEliminar = true"
                                            >
                                                Eliminar detalhes
                                            </button>
                                        </div>
                                    </template>

                                    {{-- Delete confirmation --}}
                                    <template x-if="confirmarEliminar">
                                        <div class="w-full bg-red-50 rounded-lg p-3">
                                            <p class="text-sm text-gray-900 mb-2">Tens a certeza que queres eliminar os detalhes desta saída?</p>
                                            <div class="flex gap-2">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500"
                                                    style="min-height: 44px;"
                                                    wire:loading.attr="disabled"
                                                    wire:target="eliminarDetalhes"
                                                    wire:click="eliminarDetalhes({{ $saida->id }})"
                                                >
                                                    <span wire:loading.remove wire:target="eliminarDetalhes">Eliminar detalhes</span>
                                                    <span wire:loading wire:target="eliminarDetalhes">A eliminar…</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                    style="min-height: 44px;"
                                                    @click="confirmarEliminar = false"
                                                >
                                                    Cancelar
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Foto --}}
                    @if($saida && $saida->foto_path)
                        <div class="mt-3 pt-3 border-t border-gray-100">
                            <p class="text-sm font-medium text-gray-500 mb-2">Foto</p>
                            <a href="{{ $saida->fotoUrlAssinada() }}" target="_blank" rel="noopener noreferrer" title="Abrir foto em tamanho completo">
                                <img src="{{ $saida->fotoUrlAssinada() }}"
                                     alt="Foto da saída de {{ \Carbon\Carbon::parse($dia->data)->format('d/m/Y') }}"
                                     class="rounded-lg max-w-full sm:max-w-xs max-h-48 object-cover border border-gray-200 hover:opacity-90 transition-opacity cursor-pointer"
                                     loading="lazy"
                                     width="320" height="192">
                            </a>

                            @if($isSaidaHoje)
                                <div class="mt-2 flex flex-wrap gap-2" x-data="{ confirmarEliminarFoto: false, substituindo: false }">
                                    {{-- Replace foto mode --}}
                                    <template x-if="substituindo">
                                        <div class="w-full">
                                            <input
                                                type="file"
                                                wire:model="fotoSubstituta"
                                                accept="image/jpeg,image/png,image/webp"
                                                class="block w-full text-sm text-gray-700 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100"
                                            >
                                            <div wire:loading wire:target="fotoSubstituta" class="text-sm text-gray-500 mt-1">A carregar…</div>
                                            @error('fotoSubstituta')
                                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                            @enderror
                                            <div class="flex gap-2 mt-2">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-amber-600 text-white text-sm font-medium rounded-lg hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                    style="min-height: 44px;"
                                                    wire:loading.attr="disabled"
                                                    wire:target="substituirFoto"
                                                    wire:click="substituirFoto({{ $saida->id }})"
                                                >
                                                    <span wire:loading.remove wire:target="substituirFoto">Substituir foto</span>
                                                    <span wire:loading wire:target="substituirFoto">A substituir…</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                    style="min-height: 44px;"
                                                    @click="substituindo = false"
                                                >
                                                    Cancelar
                                                </button>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Normal mode buttons --}}
                                    <template x-if="!substituindo && !confirmarEliminarFoto">
                                        <div class="flex gap-2">
                                            <button
                                                type="button"
                                                class="inline-flex items-center px-3 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                style="min-height: 44px;"
                                                @click="substituindo = true"
                                            >
                                                Substituir foto
                                            </button>
                                            <button
                                                type="button"
                                                class="inline-flex items-center px-3 py-2 bg-white text-red-600 text-sm font-medium rounded-lg border border-gray-300 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500"
                                                style="min-height: 44px;"
                                                @click="confirmarEliminarFoto = true"
                                            >
                                                Eliminar foto
                                            </button>
                                        </div>
                                    </template>

                                    {{-- Delete confirmation --}}
                                    <template x-if="confirmarEliminarFoto">
                                        <div class="w-full bg-red-50 rounded-lg p-3">
                                            <p class="text-sm text-gray-900 mb-2">Tens a certeza que queres eliminar a foto desta saída?</p>
                                            <div class="flex gap-2">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500"
                                                    style="min-height: 44px;"
                                                    wire:loading.attr="disabled"
                                                    wire:target="eliminarFoto"
                                                    wire:click="eliminarFoto({{ $saida->id }})"
                                                >
                                                    <span wire:loading.remove wire:target="eliminarFoto">Eliminar foto</span>
                                                    <span wire:loading wire:target="eliminarFoto">A eliminar…</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center px-3 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-amber-500"
                                                    style="min-height: 44px;"
                                                    @click="confirmarEliminarFoto = false"
                                                >
                                                    Cancelar
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="mt-3 pt-3 border-t border-gray-100 text-right">
                        <span class="text-sm font-medium text-gray-900">Total: {{ $dia->horasFormatadas() }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

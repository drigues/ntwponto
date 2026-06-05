# Fix v3 — Relatório Geral: reescrever Blade com componentes Filament nativos

**Objectivo:** a view do Relatório Geral usa HTML cru com classes CSS manuais em vez de componentes Filament 3. O resultado é uma página que não se integra no painel admin. Reescrever a view usando componentes nativos do Filament e corrigir a estrutura de spacing.

**Lê:** `PILAR-4-UI-UX.md` (estado vazio, copy), `CLAUDE.md` §9.2.

---

## Problemas no Blade actual

1. **Sem `space-y-6`** entre os blocos filhos de `<x-filament-panels::page>` — os cards ficam colados.
2. **`<select multiple>` nativo** — renderiza como listbox multi-linha feio em todos os browsers. Substituir por `Select::make()->multiple()` do Filament via `HasForms`.
3. **Botão com classes manuais** em vez de `<x-filament::button>`.
4. **Cards com divs manuais** em vez de `<x-filament::section>`.
5. **Inputs date com HTML nativo** em vez de `DatePicker` do Filament.
6. **`wire:loading` wrapper** engloba tudo sem spacing — deve estar dentro da secção de resultados, não a envolver o bloco inteiro.

---

## Solução: usar InteractsWithForms + componentes Filament

### Passo 1 — Actualizar a classe PHP da page

A classe Livewire/Filament da page `RelatorioGeral` deve usar `InteractsWithForms` para os filtros. Isto dá inputs nativos Filament de forma automática.

```php
<?php

namespace App\Filament\Pages;

use App\Services\RelatorioGeralService;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class RelatorioGeral extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Relatório geral';
    protected static ?string $title = 'Relatório geral';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.relatorio-geral';

    // Propriedades do form
    public ?string $de = null;
    public ?string $ate = null;
    public ?array $userIds = [];

    // Dados do relatório
    public array $linhas = [];
    public bool $temDados = false;
    public int $totalFuncionarios = 0;
    public int $totalDias = 0;
    public string $totalHorasFormatado = '0h 00m';

    public function mount(): void
    {
        $now = CarbonImmutable::now('America/Fortaleza');
        $this->de = $now->startOfMonth()->format('Y-m-d');
        $this->ate = $now->endOfMonth()->format('Y-m-d');

        $this->form->fill([
            'de' => $this->de,
            'ate' => $this->ate,
            'userIds' => [],
        ]);

        $this->filtrar();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('de')
                    ->label('Data inicial')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->required(),

                DatePicker::make('ate')
                    ->label('Data final')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->required(),

                Select::make('userIds')
                    ->label('Funcionários')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(fn () => \App\Models\User::where('role', \App\Enums\UserRole::Funcionario)
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->placeholder('Todos os funcionários'),
            ])
            ->columns(3);
    }

    public function filtrar(): void
    {
        $data = $this->form->getState();

        $de = CarbonImmutable::parse($data['de'])->startOfDay();
        $ate = CarbonImmutable::parse($data['ate'])->endOfDay();
        $userIds = ! empty($data['userIds']) ? $data['userIds'] : null;

        $service = app(RelatorioGeralService::class);
        $resultado = $service->gerar($de, $ate, $userIds);

        // Adaptar os dados do service para a view
        // (ajustar conforme a estrutura do teu DTO/Collection)
        $this->linhas = $resultado->map(fn ($linha) => [
            'userId' => $linha->userId,
            'nome' => $linha->nome,
            'cargo' => $linha->cargo,
            'diasTrabalhados' => $linha->diasTrabalhados,
            'totalMinutos' => $linha->totalMinutos,
            'mediaMinutos' => $linha->diasTrabalhados > 0
                ? intdiv($linha->totalMinutos, $linha->diasTrabalhados) : 0,
            'inconsistencias' => $linha->inconsistencias,
        ])->toArray();

        $this->temDados = count($this->linhas) > 0;
        $this->totalFuncionarios = count($this->linhas);
        $this->totalDias = collect($this->linhas)->sum('diasTrabalhados');

        $totalMin = collect($this->linhas)->sum('totalMinutos');
        $this->totalHorasFormatado = intdiv($totalMin, 60) . 'h ' . str_pad($totalMin % 60, 2, '0', STR_PAD_LEFT) . 'm';
    }

    // Helpers para formatar na view
    public static function formatarMinutos(int $minutos): string
    {
        return intdiv($minutos, 60) . 'h ' . str_pad($minutos % 60, 2, '0', STR_PAD_LEFT) . 'm';
    }

    // ... manter canAccess, etc.
}
```

> **NOTA:** este código é uma referência. Adapta à estrutura real da tua classe — mantém os métodos existentes como `canAccess()`, `getNavigationGroup()`, etc. O essencial é:
> - `implements HasForms` + `use InteractsWithForms`
> - Método `form(Form $form)` com `DatePicker` e `Select`
> - `$this->form->fill()` no `mount()`
> - `$this->form->getState()` no `filtrar()`
> - Cachear arrays (não objectos) para evitar `__PHP_Incomplete_Class`

---

### Passo 2 — Reescrever a view Blade

Ficheiro: `resources/views/filament/pages/relatorio-geral.blade.php`

```blade
<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Filtros --}}
        <x-filament::section>
            <form wire:submit="filtrar">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    {{-- Os 3 campos do form Filament --}}
                    <div class="lg:col-span-3">
                        {{ $this->form }}
                    </div>

                    {{-- Botão filtrar --}}
                    <div class="flex items-end">
                        <x-filament::button
                            type="submit"
                            class="w-full"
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
                </div>
            </form>
        </x-filament::section>

        {{-- Resultados --}}
        <div wire:loading.class="opacity-50 pointer-events-none" wire:target="filtrar" class="transition-opacity duration-200 space-y-6">

            @if(! $temDados)
                {{-- Empty state — PILAR-4: ícone 48px + título + descrição, tudo num bloco --}}
                <x-filament::section>
                    <div class="text-center py-12 px-6">
                        <x-heroicon-o-calendar class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" />
                        <h3 class="mt-3 text-sm font-semibold text-gray-900 dark:text-gray-100">Sem marcações neste período</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Altera as datas ou os funcionários seleccionados.</p>
                    </div>
                </x-filament::section>
            @else
                {{-- Tabela --}}
                <x-filament::section>
                    <div class="overflow-x-auto -mx-6 -my-4">
                        <table class="w-full table-auto divide-y divide-gray-200 dark:divide-gray-700">
                            <caption class="sr-only">Relatório geral de marcações</caption>
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Funcionário</th>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Dias trabalhados</th>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Total horas</th>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Média diária</th>
                                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Inconsistências</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        <span class="sr-only">Acções</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($linhas as $linha)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                                            <div class="font-medium text-gray-900 dark:text-white">{{ $linha['nome'] }}</div>
                                            @if(! empty($linha['cargo']))
                                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $linha['cargo'] }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-center text-gray-700 dark:text-gray-300">
                                            {{ $linha['diasTrabalhados'] }} {{ $linha['diasTrabalhados'] === 1 ? 'dia' : 'dias' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-center text-gray-700 dark:text-gray-300">
                                            {{ static::formatarMinutos($linha['totalMinutos']) }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-center text-gray-700 dark:text-gray-300">
                                            {{ static::formatarMinutos($linha['mediaMinutos']) }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-center">
                                            @if($linha['inconsistencias'] === 0)
                                                <x-filament::badge color="gray">Nenhuma</x-filament::badge>
                                            @else
                                                <x-filament::badge color="warning">
                                                    {{ $linha['inconsistencias'] }} {{ $linha['inconsistencias'] === 1 ? 'inconsistência' : 'inconsistências' }}
                                                </x-filament::badge>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-right whitespace-nowrap">
                                            <x-filament::link
                                                :href="route('relatorio', ['userId' => $linha['userId'], 'de' => $de, 'ate' => $ate])"
                                                icon="heroicon-m-arrow-right"
                                                icon-position="after"
                                                size="sm"
                                            >
                                                Ver detalhe
                                            </x-filament::link>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>

                {{-- Totais --}}
                <x-filament::section>
                    <div class="flex items-center gap-4 text-sm text-gray-600 dark:text-gray-400">
                        <span><strong class="text-gray-900 dark:text-white">{{ $totalFuncionarios }}</strong> {{ $totalFuncionarios === 1 ? 'funcionário' : 'funcionários' }}</span>
                        <span class="text-gray-300 dark:text-gray-600">·</span>
                        <span><strong class="text-gray-900 dark:text-white">{{ $totalDias }}</strong> dias trabalhados</span>
                        <span class="text-gray-300 dark:text-gray-600">·</span>
                        <span><strong class="text-gray-900 dark:text-white">{{ $totalHorasFormatado }}</strong> total</span>
                    </div>
                </x-filament::section>
            @endif

        </div>

    </div>
</x-filament-panels::page>
```

---

## O que mudou e porquê

| Antes (errado) | Depois (correcto) | Motivo |
|---|---|---|
| Blocos filhos sem spacing | `<div class="space-y-6">` no wrapper | Cards colados sem respiração |
| `<div class="rounded-xl bg-white shadow-sm ring-1 ...">` manual | `<x-filament::section>` | Componente Filament nativo, já tem shadow/ring/dark mode |
| `<select multiple>` nativo | `Select::make()->multiple()->searchable()` via InteractsWithForms | Select nativo é inutilizável; Filament Select dá dropdown com chips |
| `<input type="date">` nativo | `DatePicker::make()->native(false)` | Filament DatePicker tem calendário popup, formatação pt, dark mode |
| `<button class="fi-btn fi-btn-size-md ...">` manual | `<x-filament::button>` | Classes manuais são frágeis; componente garante consistência |
| `<span class="inline-flex items-center rounded-full ...">` badge manual | `<x-filament::badge>` | Badge nativa com cores Filament |
| `<a class="text-primary-600 ...">` link manual | `<x-filament::link>` | Link com ícone e hover nativos |
| SVG inline para ícone | `<x-heroicon-o-calendar>` | Heroicons já vêm com Filament, componente limpo |
| Objectos DTO no cache | Arrays simples (`->toArray()`) | Evita `__PHP_Incomplete_Class` ao desserializar |
| `wire:loading` envolve tudo fora de estrutura | `wire:loading` dentro do `space-y-6`, após filtros | Loading não afecta os filtros |
| Loading indicator SVG manual | `<x-filament::loading-indicator>` | Componente nativo |

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

## Critérios de aceitação

- [ ] Filtros renderizam com DatePicker calendar popup (não input date nativo)
- [ ] Select de funcionários renderiza com dropdown, chips de selecção e search
- [ ] Botão "Filtrar período" usa componente Filament com cor primária
- [ ] Espaçamento vertical de 24px entre todos os cards (via `space-y-6`)
- [ ] Empty state com ícone de 48px (h-12 w-12), título e descrição dentro do mesmo `<x-filament::section>`
- [ ] Tabela com headers separados, padding, hover nas linhas
- [ ] Badges de inconsistência com `<x-filament::badge>` (gray/warning)
- [ ] Link "Ver detalhe" com `<x-filament::link>` e ícone seta
- [ ] Dark mode funcional em todos os componentes
- [ ] Cache do service devolve arrays, não objectos — sem risco de `__PHP_Incomplete_Class`
- [ ] Todos os testes existentes passam

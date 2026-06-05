# Fix v2 — Relatório Geral: estrutura, proporções e conformidade PILAR-4

**Objetivo:** a página `/admin/relatorios-geral` foi parcialmente corrigida mas continua com problemas graves de estrutura e proporções. Este prompt corrige exactamente o que está mal.
**Lê antes de implementar:** `PILAR-4-UI-UX.md` (secção "Estado Vazio", exemplo HTML exacto), `CLAUDE.md` §9.2.

---

## Problemas actuais a corrigir (por ordem de gravidade)

### Problema 1 — Ícone do empty state gigante (~400px)
O PILAR-4 define **48–64px** (`h-12 w-12` ou `h-16 w-16`). O ícone actual ocupa praticamente a página inteira dentro de um card cinza. Isto está completamente errado.

**Fix exacto:**
```html
<!-- O ícone TEM de usar h-12 w-12 (48px). NUNCA maior. -->
<svg class="mx-auto h-12 w-12 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v9.75" />
</svg>
```

### Problema 2 — Empty state fora da estrutura do PILAR-4
O texto "Sem marcações neste período" e "Altera as datas..." estão FORA do card, separados do ícone. O PILAR-4 define uma estrutura única e coesa:

**Fix exacto — estrutura completa do empty state:**
```html
<div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5">
    <div class="text-center py-12 px-6">
        <svg class="mx-auto h-12 w-12 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 9v9.75" />
        </svg>
        <h3 class="mt-3 text-sm font-semibold text-gray-900">Sem marcações neste período</h3>
        <p class="mt-1 text-sm text-gray-500">Altera as datas ou os funcionários seleccionados.</p>
    </div>
</div>
```

**Regras:**
- Ícone, título, descrição — tudo DENTRO do mesmo `<div>` contentor
- Ícone: `h-12 w-12` (48px) — nunca maior
- Título: `text-sm font-semibold` com `mt-3`
- Descrição: `text-sm text-gray-500` com `mt-1`
- Padding do contentor: `py-12 px-6`
- Sem card/background separado para o ícone — é tudo um bloco centrado

### Problema 3 — Filtros empilhados em coluna única no desktop
Os 3 campos + botão estão todos em coluna, ocupando 100% da largura. No desktop devem estar lado a lado.

**Fix exacto:**
```html
<div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 p-6 mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
        <!-- Campo: Data inicial -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Data inicial</label>
            <input type="date" wire:model="dataInicial"
                   class="fi-input block w-full rounded-lg border-gray-300 shadow-sm text-base
                          focus:border-primary-500 focus:ring-primary-500">
        </div>

        <!-- Campo: Data final -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Data final</label>
            <input type="date" wire:model="dataFinal"
                   class="fi-input block w-full rounded-lg border-gray-300 shadow-sm text-base
                          focus:border-primary-500 focus:ring-primary-500">
        </div>

        <!-- Campo: Funcionários -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Funcionários</label>
            <select wire:model="funcionarioIds" multiple
                    class="fi-input block w-full rounded-lg border-gray-300 shadow-sm text-base
                           focus:border-primary-500 focus:ring-primary-500">
                <!-- opções -->
            </select>
        </div>

        <!-- Botão -->
        <div>
            <button type="button" wire:click="filtrar"
                    class="fi-btn fi-btn-size-md fi-btn-color-primary inline-flex items-center
                           rounded-lg px-4 py-2.5 text-sm font-semibold text-white shadow-sm
                           bg-primary-600 hover:bg-primary-500 focus-visible:outline
                           focus-visible:outline-2 focus-visible:outline-offset-2
                           focus-visible:outline-primary-600 w-full justify-center
                           disabled:opacity-50"
                    wire:loading.attr="disabled" wire:target="filtrar">
                <svg wire:loading wire:target="filtrar" class="animate-spin -ml-1 mr-2 h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Filtrar período
            </button>
        </div>
    </div>
</div>
```

**Layout resultante:**
- Mobile (`< sm`): 1 coluna, campos empilhados
- Tablet (`sm`): 2 colunas (2×2)
- Desktop (`lg`): 4 colunas lado a lado numa linha

### Problema 4 — Select de funcionários com altura excessiva
O select actual parece ter altura a mais e não usa estilo Filament. Se possível, usar Filament Select component (`<x-filament::input.select>`) ou pelo menos o select com classes Filament. Altura normal: `py-2.5` como os outros inputs.

---

## Checklist de validação visual (conferir no browser antes de fechar)

```
[ ] Filtros em grid horizontal no desktop (4 colunas lado a lado)
[ ] Filtros empilhados em mobile (1 coluna)
[ ] Todos os inputs com border arredondado, focus ring, text-base (16px)
[ ] Botão "Filtrar período" com cor primária, aspecto de botão real
[ ] Botão com spinner durante wire:loading
[ ] Empty state: ícone h-12 w-12 (48px) — NUNCA maior
[ ] Empty state: ícone + título + descrição DENTRO do mesmo contentor
[ ] Empty state: centrado, com py-12, dentro de card com ring e shadow
[ ] Nenhum texto do empty state fora do card
[ ] Tabela (quando há dados): com padding, headers separados, hover nas linhas
[ ] Espaço de 24px (mb-6) entre card de filtros e card de resultados
```

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

## Critérios de aceitação

- [ ] Empty state visualmente idêntico ao exemplo do PILAR-4 — ícone pequeno (48px), texto abaixo, tudo num bloco coeso.
- [ ] Filtros lado a lado no desktop, empilhados no mobile.
- [ ] Botão com aspecto de botão primário (cor, padding, hover).
- [ ] Todos os testes existentes continuam verdes.

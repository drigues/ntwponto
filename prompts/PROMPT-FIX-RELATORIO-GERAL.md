# Fix — Relatório Geral: layout, componentes Filament e conformidade PILAR-4

**Objetivo:** corrigir a página `Relatório geral` do painel admin que está visualmente partida — filtros crus, tabela sem styling, headers colados, espaçamento inexistente.
**Lê:** `PILAR-4-UI-UX.md` (4 estados, copy, acessibilidade, responsividade), `PILAR-2-BOAS-PRATICAS.md` (performance), `CLAUDE.md` §9.2.

---

## Contexto do problema

A página `/admin/relatorios-geral` tem estes defeitos visuais:

1. **Filtros usam HTML nativo** em vez de componentes Filament (DatePicker, Select, botão primário).
2. **Layout dos filtros desorganizado** — campos empilhados sem grid, sem card contentor.
3. **Headers da tabela colados** — "FuncionárioCargoDias trabalhadosTotal horasMédia diáriaInconsistências" aparecem sem espaçamento (falta `<table>` com classes adequadas ou Filament Table component).
4. **Tabela sem styling** — sem borders, sem padding nas células, sem hover, sem alternância de fundo.
5. **Botão "Filtrar período" sem aspecto de botão** — parece link de texto.
6. **Espaçamento geral pobre** — zero respiração entre secções.
7. **Estado com 0 dias e 0 horas** não tem tratamento visual — devia indicar "Sem marcações neste período".
8. **Não está responsive** — em mobile a tabela vai ficar cortada.

---

## RED — testes a escrever/actualizar

Ficheiro `tests/Feature/RelatorioGeralTest.php` — adicionar ou verificar que existem:

```
it('renders the relatorio geral page successfully for admin')
it('displays filters section with date inputs and funcionario select')
it('shows empty state when no marcacoes exist in period')
it('shows table with proper column headers when data exists')
it('renders "Ver detalhe" link pointing to individual report')
```

Confirma que os testes existentes continuam verdes. Se algum teste actual verifica HTML exacto da view, actualiza-o para reflectir a nova estrutura.

---

## GREEN — implementação

### 1. Secção de filtros — usar componentes Filament

Reconstruir a secção de filtros dentro de um card Filament (`<x-filament::section>` ou div com classes `fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 p-6`):

- **Layout em grid**: `grid grid-cols-1 md:grid-cols-4 gap-4 items-end`
- **Campo "De"**: usar `<x-filament::input.wrapper>` com `<input type="date">` estilizado, ou idealmente Livewire + Filament DatePicker.
- **Campo "Até"**: idem.
- **Campo "Funcionários"**: usar Select Filament ou `<select>` com classes Filament (`fi-select-input`), com opção "Todos" como default.
- **Botão "Filtrar"**: `<x-filament::button type="submit">Filtrar período</x-filament::button>` — botão primário, cor do tema.

Labels em sentence case, sem dois pontos. Exemplo: "Data inicial", "Data final", "Funcionários".

### 2. Tabela de resultados — usar Filament Table ou tabela estilizada

Opção preferida: Filament Table component nativo se a page já estende `HasTable`. Se não, usar tabela HTML com classes Tailwind Filament:

```html
<div class="fi-ta rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="fi-ta-table w-full table-auto divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="fi-ta-header-cell px-4 py-3 text-left text-sm font-semibold text-gray-950">
                        Funcionário
                    </th>
                    <!-- ... demais colunas -->
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="fi-ta-cell px-4 py-3 text-sm text-gray-700">
                        ...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
```

Colunas obrigatórias com espaçamento adequado:
| Coluna | Alinhamento | Notas |
|---|---|---|
| Funcionário | esquerda | Nome + cargo abaixo em texto mais pequeno e cinza |
| Dias trabalhados | centro | "X dias" |
| Total horas | centro | "Xh XXm" |
| Média diária | centro | "Xh XXm" |
| Inconsistências | centro | badge com cor (0 = verde/cinza, >0 = âmbar/vermelho) |
| Acção | direita | link/botão "Ver detalhe" estilizado |

Remover coluna "Cargo" separada — integrar no campo "Funcionário" como subtexto (mais limpo).

### 3. Estado vazio (PILAR-4 obrigatório)

Quando o período não tem dados, NÃO mostrar tabela com zeros. Mostrar estado vazio:

```html
<div class="text-center py-12">
    <svg class="mx-auto h-12 w-12 text-gray-400"><!-- ícone calendário/documento --></svg>
    <h3 class="mt-2 text-sm font-semibold text-gray-900">Sem marcações neste período</h3>
    <p class="mt-1 text-sm text-gray-500">Altera as datas ou os funcionários seleccionados.</p>
</div>
```

Um funcionário com 0 dias e 0 horas num período onde outros têm dados pode aparecer na tabela, mas com os valores em cinza claro e sem link "Ver detalhe".

### 4. Estado loading (PILAR-4 obrigatório)

Enquanto o Livewire processa o filtro:
- Skeleton ou spinner sobre a tabela com `wire:loading`.
- Botão "Filtrar" com spinner e `disabled` durante o loading.

```html
<div wire:loading.class="opacity-50 pointer-events-none" wire:target="filtrar">
    <!-- tabela -->
</div>
```

### 5. Responsividade

- Filtros: 1 coluna em mobile, 4 colunas em desktop (`grid-cols-1 md:grid-cols-4`).
- Tabela: `overflow-x-auto` no contentor para scroll horizontal em mobile.
- Touch targets ≥ 44×44px nos botões e links.
- Inputs com `text-base` (16px) para evitar zoom no iOS.

### 6. Acessibilidade

- `<table>` com `<caption class="sr-only">Relatório geral de marcações</caption>`.
- `<th scope="col">` em todos os headers.
- Link "Ver detalhe" com `aria-label="Ver detalhe de {nome}"`.
- Focus visible em todos os elementos interactivos.

### 7. Copy — conformidade PILAR-4

- Título da página: "Relatório geral" ✅ (já está correcto).
- Botão: "Filtrar período" → manter (verbo + objecto ✅).
- Labels: sentence case, sem dois pontos.
- Link: "Ver detalhe" (não "Clica aqui", não "Ver").
- Inconsistências com badge: "Nenhuma" (texto) ou número com ícone de alerta.

---

## Estrutura final esperada da página

```
┌─────────────────────────────────────────────────┐
│ Relatório geral                          [h1]   │
├─────────────────────────────────────────────────┤
│ ┌─ Card de filtros ───────────────────────────┐ │
│ │ [Data inicial]  [Data final]  [Funcionários]│ │
│ │                          [Filtrar período]  │ │
│ └─────────────────────────────────────────────┘ │
│                                                 │
│ ┌─ Card da tabela ────────────────────────────┐ │
│ │ Funcionário    Dias   Horas  Média  Incons. │ │
│ │────────────────────────────────────────────│ │
│ │ João Silva     18     144h   8h00   0    →  │ │
│ │  Programador                                │ │
│ │ Maria Santos   15     120h   8h00   2 ⚠  →  │ │
│ │  Designer                                   │ │
│ └─────────────────────────────────────────────┘ │
│                                                 │
│ Totais: 2 funcionários · 33 dias · 264h         │
└─────────────────────────────────────────────────┘
```

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

## Critérios de aceitação

- [ ] Filtros usam componentes Filament ou classes fi-* — zero inputs HTML nativos crus.
- [ ] Tabela com padding, borders, hover, headers separados e legíveis.
- [ ] Estado vazio com ícone + título + descrição quando não há dados (PILAR-4).
- [ ] Estado loading com wire:loading durante filtragem.
- [ ] Tabela com overflow-x-auto — testada a 320px sem cortes horizontais na página.
- [ ] Linha de totais agregados abaixo da tabela.
- [ ] Badge visual nas inconsistências (0 = cinza, >0 = âmbar).
- [ ] Copy em sentence case, botão "verbo + objecto".
- [ ] Acessibilidade: caption sr-only, th scope=col, aria-label nos links, focus visible.
- [ ] Testes existentes continuam verdes + novos testes para empty state.
- [ ] Cache fix: confirmar que `Cache::remember` no `RelatorioGeralService` não causa `__PHP_Incomplete_Class` — se necessário, cachear arrays e reconstruir DTOs ao ler.

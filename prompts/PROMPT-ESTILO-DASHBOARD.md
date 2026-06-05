# Prompt — Estilizar secções do dashboard admin: Presença de hoje + Horas da semana

**Objetivo:** as secções "Presença de hoje" e "Horas da semana" no Painel de Controlo do admin estão em texto corrido sem estrutura visual. Aplicar hierarquia, espaçamento, badges, tabela formatada e design consistente com o resto do painel Filament.
**Lê:** `PILAR-4-UI-UX.md` (4 estados, copy, contraste 4.5:1, responsividade, tabelas com scroll horizontal em mobile).

---

## SECÇÃO 1 — Presença de hoje

### O que está errado
Os dados estão em texto corrido — nomes, estados ("A trabalhar", "Dia concluído"), horas e a lista de ausentes aparecem como parágrafos sem separação visual. Não há distinção entre os funcionários presentes e ausentes.

### Layout pretendido

```
┌─────────────────────────────────────────────────────────┐
│  Presença de hoje — sexta-feira, 05/06/2026             │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  Presentes (3)                                          │
│  ┌──────────────────────────────────────────────┐       │
│  │ 🟢 Rebeca Ana Soares de Amorim               │       │
│  │    A trabalhar · Entrada: 07:15               │       │
│  ├──────────────────────────────────────────────┤       │
│  │ 🟢 Igor Santiago Macedo Coelho                │       │
│  │    A trabalhar · Entrada: 07:15               │       │
│  ├──────────────────────────────────────────────┤       │
│  │ ✅ Thiago — Diretor                           │       │
│  │    Dia concluído · Entrada: 08:00             │       │
│  └──────────────────────────────────────────────┘       │
│                                                         │
│  Ausentes (4)                                           │
│  Carlota Rafaela Alves · Constança Sá de Machado ·      │
│  Letícia Faria · Tieta · Quenga                          │
│                                                         │
└─────────────────────────────────────────────────────────┘
```

### Implementação

**Presentes — lista de cards ou list items:**

```html
<div class="space-y-3">
    <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide">
        Presentes ({{ $presentes->count() }})
    </h3>

    <div class="divide-y divide-gray-100">
        @foreach($presentes as $funcionario)
        <div class="flex items-center justify-between py-3">
            <div class="flex items-center gap-3">
                {{-- Avatar/iniciais --}}
                <div class="w-9 h-9 rounded-full bg-orange-100 text-orange-700
                            flex items-center justify-center text-sm font-semibold">
                    {{ substr($funcionario->name, 0, 1) }}
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-900">
                        {{ $funcionario->name }}
                        @if($funcionario->cargo)
                            <span class="text-gray-400 font-normal">· {{ $funcionario->cargo }}</span>
                        @endif
                    </p>
                    <p class="text-xs text-gray-500">
                        Entrada: {{ $funcionario->entrada_hora }}
                    </p>
                </div>
            </div>

            {{-- Badge de estado --}}
            @if($funcionario->dia_concluido)
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full
                             text-xs font-medium bg-green-50 text-green-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                    Dia concluído
                </span>
            @else
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full
                             text-xs font-medium bg-blue-50 text-blue-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                    A trabalhar
                </span>
            @endif
        </div>
        @endforeach
    </div>
</div>
```

**Ausentes — secção mais discreta:**

```html
<div class="mt-6 pt-4 border-t border-gray-100">
    <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">
        Ausentes ({{ $ausentes->count() }})
    </h3>
    <div class="flex flex-wrap gap-2">
        @foreach($ausentes as $ausente)
            <span class="inline-flex items-center px-2.5 py-1 rounded-full
                         text-xs font-medium bg-gray-100 text-gray-600">
                {{ $ausente->name }}
            </span>
        @endforeach
    </div>
</div>
```

**Regras visuais:**
- Presentes: lista vertical com dividers, nomes em `text-gray-900`, horas em `text-gray-500`
- Badge "A trabalhar": fundo azul claro, bolinha azul com `animate-pulse` (indica actividade em curso)
- Badge "Dia concluído": fundo verde claro, bolinha verde estática
- Ausentes: tags/chips cinza discretos, inline com `flex-wrap` — não precisam de destaque
- Avatar com iniciais em círculo laranja (brand) — leve mas dá identidade visual
- `prefers-reduced-motion`: desactivar `animate-pulse` (PILAR-4)
- Secção vazia ("Nenhum presente" ou "Nenhum ausente"): texto subtil, sem secção vazia pendurada

---

## SECÇÃO 2 — Horas da semana

### O que está errado
- Headers dos dias colados: "segterquaqui" em vez de colunas separadas
- Tabela sem borders, padding ou alinhamento
- Nomes longos desalinham tudo
- Sem estilo alternado nas linhas
- "—" sem alinhamento central
- Coluna "Total" não se destaca

### Layout pretendido

```
┌──────────────────────────────────────────────────────────────────────┐
│  Horas da semana — 01/06 a 07/06/2026                               │
├──────────────────────────────────────────────────────────────────────┤
│                                                                      │
│  Funcionário              Seg   Ter   Qua   Qui   Sex  Sáb  Dom  Total │
│  ─────────────────────── ───── ───── ───── ───── ──── ──── ──── ────── │
│  Thiago                    —     —     —   5h00m   —    —    —   5h00m │
│  Constança Sá de Machado   —     —     —     —     —    —    —   0h00m │
│  Carlota Rafaela Alves     —     —     —     —     —    —    —   0h00m │
│  ...                                                                 │
│                                                                      │
└──────────────────────────────────────────────────────────────────────┘
```

### Implementação

```html
<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-200">
                <th class="text-left py-3 px-3 text-xs font-semibold text-gray-500
                           uppercase tracking-wide whitespace-nowrap">
                    Funcionário
                </th>
                @foreach($diasDaSemana as $dia)
                    <th class="text-center py-3 px-2 text-xs font-semibold uppercase tracking-wide
                               whitespace-nowrap
                               {{ $dia->isToday() ? 'text-orange-600' : 'text-gray-500' }}">
                        {{ $dia->locale('pt')->shortDayName }}
                        <span class="block text-[10px] font-normal normal-case text-gray-400">
                            {{ $dia->format('d/m') }}
                        </span>
                    </th>
                @endforeach
                <th class="text-center py-3 px-3 text-xs font-semibold text-gray-900
                           uppercase tracking-wide whitespace-nowrap bg-gray-50">
                    Total
                </th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach($funcionarios as $func)
                <tr class="hover:bg-gray-50 transition-colors">
                    {{-- Nome com truncate para nomes longos --}}
                    <td class="py-3 px-3 whitespace-nowrap">
                        <span class="font-medium text-gray-900 max-w-[200px] truncate block"
                              title="{{ $func->name }}">
                            {{ $func->name }}
                        </span>
                    </td>

                    {{-- Horas de cada dia --}}
                    @foreach($diasDaSemana as $dia)
                        <td class="text-center py-3 px-2 whitespace-nowrap
                                   {{ $dia->isToday() ? 'bg-orange-50/50' : '' }}">
                            @if($func->horasDoDia($dia))
                                <span class="text-gray-900 font-medium text-xs">
                                    {{ $func->horasDoDia($dia) }}
                                </span>
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                    @endforeach

                    {{-- Total semanal em destaque --}}
                    <td class="text-center py-3 px-3 whitespace-nowrap bg-gray-50">
                        <span class="font-semibold text-gray-900 text-xs">
                            {{ $func->totalSemanal }}
                        </span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
```

**Regras visuais:**
- `overflow-x-auto` no container — scroll horizontal em mobile (PILAR-4)
- Headers dos dias em colunas separadas com `whitespace-nowrap`
- Abreviatura do dia + data por baixo (ex: "Seg" + "01/06") para contexto
- Dia actual destacado: header em `text-orange-600`, coluna com `bg-orange-50/50`
- Coluna "Total" com fundo `bg-gray-50` para se destacar do resto
- Nomes longos com `truncate` a 200px + `title` para tooltip com nome completo
- "—" para dias sem horas: cor `text-gray-300` (discreta, não distrai)
- Horas preenchidas: `font-medium text-gray-900` (destaque)
- `hover:bg-gray-50` nas linhas para feedback visual
- `divide-y divide-gray-100` entre linhas — subtil mas estruturado
- Sem borders pesados (estilo Filament: limpo, separadores leves)

---

## Ambas as secções — container

Cada secção deve estar num card Filament consistente com o resto do painel:

```html
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">
        Presença de hoje — {{ now()->locale('pt')->isoFormat('dddd, DD/MM/YYYY') }}
    </h2>
    {{-- conteúdo --}}
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mt-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">
        Horas da semana — {{ $inicioSemana->format('d/m') }} a {{ $fimSemana->format('d/m/Y') }}
    </h2>
    {{-- conteúdo --}}
</div>
```

---

## RED — testes

```php
// tests/Feature/Admin/DashboardTest.php

// Presença de hoje
it('dashboard shows presença de hoje section with date')
it('lists present employees with entry time and status badge')
it('shows "A trabalhar" badge for employees without saida')
it('shows "Dia concluído" badge for employees with saida')
it('lists absent employees as chips')
it('handles zero presentes with appropriate empty state')
it('handles zero ausentes without showing empty section')

// Horas da semana
it('dashboard shows horas da semana section with date range')
it('table has separate column for each day of the week')
it('shows "—" for days without marcacoes')
it('highlights today column')
it('shows total hours per employee in last column')
it('table is scrollable horizontally on small screens')
```

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação

### Presença de hoje
- [ ] Cada funcionário presente tem: avatar com inicial, nome, cargo, hora de entrada, badge de estado
- [ ] Badge "A trabalhar" em azul com bolinha animada
- [ ] Badge "Dia concluído" em verde com bolinha estática
- [ ] Ausentes aparecem como chips cinza discretos com `flex-wrap`
- [ ] 0 presentes → mensagem "Nenhum funcionário presente" (não secção vazia)
- [ ] 0 ausentes → secção "Ausentes" não aparece
- [ ] `prefers-reduced-motion` desactiva `animate-pulse`

### Horas da semana
- [ ] Colunas dos dias **separadas** — "Seg", "Ter", "Qua", "Qui", "Sex", "Sáb", "Dom"
- [ ] Cada header tem dia + data (ex: "Qui" + "05/06")
- [ ] Coluna do dia actual com destaque laranja subtil
- [ ] Coluna "Total" com fundo cinza claro
- [ ] Nomes longos truncados com tooltip
- [ ] "—" discreto para dias vazios
- [ ] Scroll horizontal funcional em mobile
- [ ] Hover nas linhas da tabela

### Geral
- [ ] Ambas as secções em cards `bg-white rounded-xl shadow-sm border`
- [ ] Consistente com o estilo visual do Filament
- [ ] Testado a 320px sem cortes (scroll horizontal na tabela)
- [ ] Contraste texto ≥ 4.5:1 em todos os elementos

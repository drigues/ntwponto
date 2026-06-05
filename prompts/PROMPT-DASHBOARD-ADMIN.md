# Prompt — Dashboard admin com resumo diário e semanal

**Objetivo:** substituir o dashboard padrão do Filament (widgets "Bem-vindo" e "filament v5.6.6") por um painel personalizado com métricas operacionais: total de funcionários, quem entrou/não entrou hoje, e horas trabalhadas na semana.
**Dependências:** Prompts 1–5 já executados (users, marcações, services).
**Lê:** `PILAR-4-UI-UX.md` (4 estados, copy, responsividade), `PILAR-2-BOAS-PRATICAS.md` (eager loading, cache, performance), `CLAUDE.md` §8.2.

---

## RED — testes

Cria `tests/Feature/Admin/DashboardTest.php`:

```php
// Acesso
it('blocks non-admin from accessing dashboard with 403')
it('admin can access dashboard')

// Widget: total de funcionários
it('displays total active funcionarios count')
it('does not count soft-deleted funcionarios')
it('does not count admin users in funcionarios count')

// Widget: presença do dia
it('lists funcionarios who registered entrada today')
it('lists funcionarios who have NOT registered entrada today')
it('shows correct hora de entrada for each present funcionario')
it('shows status of each present funcionario — em curso or dia concluido')
it('updates presença when a new marcacao is registered')
it('handles day with zero marcacoes — all absent')

// Widget: horas da semana
it('shows total hours worked per funcionario for current week Monday-Sunday')
it('computes hours correctly across multiple days')
it('shows 0h for funcionarios with no marcacoes this week')
it('handles incomplete days without crashing — shows partial or em curso')
it('orders funcionarios by total hours descending')
```

---

## GREEN — implementação

### 1. Remover widgets padrão do Filament

No `AdminPanelProvider` (ou `app/Providers/Filament/AdminPanelProvider.php`):

```php
// Remover os widgets padrão
->widgets([
    // NÃO incluir AccountWidget nem FilamentInfoWidget
])
```

Ou na dashboard page personalizada, registar apenas os widgets customizados.

### 2. Criar Dashboard Page customizada

Opção recomendada: criar uma custom Filament Dashboard page que substitui a padrão, com os 3 widgets.

```php
// app/Filament/Pages/Dashboard.php
namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Painel de controlo';

    public function getWidgets(): array
    {
        return [
            Widgets\ResumoGeralWidget::class,
            Widgets\PresencaDiaWidget::class,
            Widgets\HorasSemanaWidget::class,
        ];
    }

    public function getColumns(): int|string|array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 3,
        ];
    }
}
```

### 3. Widget 1 — Resumo geral (stats cards)

`app/Filament/Widgets/ResumoGeralWidget.php`

Usar `StatsOverviewWidget` do Filament com 3 cards numa linha:

```
┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐
│  Funcionários    │  │  Presentes hoje │  │  Ausentes hoje  │
│       12         │  │       8         │  │       4         │
│  activos         │  │  deram entrada  │  │  sem entrada    │
└─────────────────┘  └─────────────────┘  └─────────────────┘
```

- **Funcionários:** `User::where('role', 'funcionario')->whereNull('deleted_at')->count()`
- **Presentes hoje:** funcionários com marcação `entrada` no `data_civil` de hoje (America/Fortaleza)
- **Ausentes hoje:** total funcionários − presentes

Cards com:
- Ícone ou cor indicativa (verde para presentes, âmbar para ausentes)
- Descrição abaixo do número (ex: "activos", "deram entrada", "sem entrada")
- Sem link clicável nos cards (são métricas estáticas)

### 4. Widget 2 — Presença do dia (duas listas)

`app/Filament/Widgets/PresencaDiaWidget.php`

Widget custom (não StatsOverview) com duas secções lado a lado em desktop, empilhadas em mobile:

```
┌──────────────────────────────────────────────────────────────┐
│  Presença de hoje — sexta-feira, 05/06/2026                  │
├─────────────────────────────┬────────────────────────────────┤
│  ✅ Presentes (8)           │  ⚠️ Ausentes (4)               │
│                             │                                │
│  Thiago · Diretor           │  Ana Silva · Vendedora         │
│  Entrada: 08:00             │  Maria Costa · Contabilista    │
│  Status: Dia concluído      │  Pedro Santos · Motorista      │
│                             │  João Alves · Armazém          │
│  João Pereira · Técnico     │                                │
│  Entrada: 08:15             │                                │
│  Status: A trabalhar        │                                │
│  (...)                      │                                │
└─────────────────────────────┴────────────────────────────────┘
```

Para cada **presente**:
- Nome + cargo
- Hora de entrada (hora local Fortaleza)
- Status actual:
  - `"A trabalhar"` — tem entrada, sem saída ainda
  - `"Em pausa"` — tem inicio_pausa, sem fim_pausa
  - `"Dia concluído"` — tem saída registada
  - Cor/badge para cada status: verde (a trabalhar), âmbar (pausa), azul (concluído)

Para cada **ausente**:
- Nome + cargo
- Sem informação adicional (não têm marcações)

Ordenação:
- Presentes: por hora de entrada (mais cedo primeiro)
- Ausentes: por nome alfabético

Dados:
```php
$hoje = now()->timezone('America/Fortaleza')->toDateString();

// Funcionários com entrada hoje
$presentes = User::where('role', 'funcionario')
    ->whereNull('deleted_at')
    ->whereHas('marcacoes', fn ($q) => 
        $q->where('tipo', TipoMarcacao::Entrada)
          ->whereDate('data_civil', $hoje)
    )
    ->with(['marcacoes' => fn ($q) => $q->whereDate('data_civil', $hoje)])
    ->get();

// Funcionários sem entrada hoje
$ausentes = User::where('role', 'funcionario')
    ->whereNull('deleted_at')
    ->whereDoesntHave('marcacoes', fn ($q) =>
        $q->where('tipo', TipoMarcacao::Entrada)
          ->whereDate('data_civil', $hoje)
    )
    ->orderBy('name')
    ->get();
```

### 5. Widget 3 — Horas da semana

`app/Filament/Widgets/HorasSemanaWidget.php`

Tabela com uma linha por funcionário, mostrando horas de cada dia da semana actual (segunda a domingo):

```
┌──────────────────────────────────────────────────────────────────────┐
│  Horas da semana — 02/06 a 08/06/2026                               │
├───────────────┬──────┬──────┬──────┬──────┬──────┬──────┬───────────┤
│ Funcionário   │ Seg  │ Ter  │ Qua  │ Qui  │ Sex  │ Total│           │
├───────────────┼──────┼──────┼──────┼──────┼──────┼──────┼───────────┤
│ Thiago        │ 8:00 │ 7:30 │ 8:15 │ 7:45 │ 5:00 │36:30 │           │
│ João Pereira  │ 8:00 │ 8:00 │  —   │ 8:00 │  —   │24:00 │           │
│ Ana Silva     │  —   │  —   │  —   │  —   │  —   │ 0:00 │           │
└───────────────┴──────┴──────┴──────┴──────┴──────┴──────┴───────────┘
```

Detalhes:
- Semana: segunda a domingo da semana actual (usando `Carbon::now()->startOfWeek()` com locale pt)
- Cada célula: horas trabalhadas nesse dia (via `CalculoHorasService::horasDoDia()`)
- Dia incompleto (sem saída): mostrar `"…"` ou valor parcial em itálico/cinza
- Dia sem marcações: `"—"`
- Coluna **Total**: soma das horas da semana
- Ordenação: por total de horas descendente (quem trabalhou mais no topo)
- Sábado e domingo: incluir apenas se houver marcações (não mostrar colunas vazias)

Performance:
- Uma query única para todas as marcações da semana: `Marcacao::doPeriodo($inicio, $fim)->with('user')->get()` — agrupar em memória
- `Cache::remember('dashboard:horas-semana', 300, ...)` — TTL 5 min, invalidar via Observer no Marcacao
- Eager loading: sem N+1

Responsividade:
- Em mobile: tabela com scroll horizontal ou layout alternativo (stack vertical por funcionário)
- `text-sm` nos valores para caber em ecrãs pequenos

### 6. Estilos e 4 estados (PILAR-4)

Cada widget deve ter os 4 estados:

- **Loading:** skeleton (Filament widgets já têm loading nativo, verificar que está activo)
- **Empty:** mensagem contextual:
  - Widget presença: "Nenhum funcionário registado. Cria funcionários na secção Funcionários."
  - Widget horas: "Sem marcações esta semana."
- **Error:** toast ou mensagem inline se a query falhar
- **Filled:** estado normal com dados

### 7. Copy (PILAR-4)

- Título do dashboard: **"Painel de controlo"** (sentence case)
- Títulos dos widgets: sentence case, descritivos
- Datas em português: "sexta-feira, 05/06/2026"
- Sem "Bem-vindo" nem informação do Filament
- Status em português: "A trabalhar", "Em pausa", "Dia concluído"

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação

### Remoção dos widgets padrão
- [ ] Widget "Bem-vindo" removido
- [ ] Widget "filament v5.6.6" removido
- [ ] Nenhum widget padrão do Filament visível

### Widget resumo geral
- [ ] 3 cards: total funcionários, presentes hoje, ausentes hoje
- [ ] Conta apenas funcionários activos (não soft-deleted, não admin)
- [ ] Números correctos e consistentes entre si (presentes + ausentes = total)

### Widget presença do dia
- [ ] Secção "Presentes" lista funcionários com entrada hoje, com hora e status
- [ ] Secção "Ausentes" lista funcionários sem entrada hoje, com nome e cargo
- [ ] Status correcto: "A trabalhar" / "Em pausa" / "Dia concluído"
- [ ] Ordenação: presentes por hora de entrada, ausentes por nome

### Widget horas da semana
- [ ] Tabela com dias da semana actual e total
- [ ] Horas calculadas correctamente via CalculoHorasService
- [ ] Dias sem marcações mostram "—"
- [ ] Dias incompletos mostram indicador visual (não crash)
- [ ] Ordenação por total descendente
- [ ] Sem N+1 (verificar com debugbar ou assertQueryCount)

### Geral
- [ ] Dashboard carrega em < 1s para 20 funcionários
- [ ] Responsivo: testado a 320px sem cortes
- [ ] Todos os testes existentes continuam verdes

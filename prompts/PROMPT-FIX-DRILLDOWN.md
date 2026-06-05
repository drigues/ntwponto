# Prompt — Corrigir drill-down do Relatório Geral para Individual

**Objetivo:** o link "Ver detalhe" no Relatório Geral do admin abre o relatório individual do funcionário errado — mostra os dados do admin logado em vez do funcionário seleccionado. Corrigir o link, a rota e o componente para exibir os dados do funcionário correcto. Renomear o link para "Ver relatório".
**Dependências:** Relatório Geral e Individual já implementados.
**Lê:** `PILAR-3-SEGURANCA.md` (autorização), `PILAR-4-UI-UX.md` (copy), `CLAUDE.md` §9.1 e §9.2.

---

## Diagnóstico do bug

A URL gerada ao clicar "Ver detalhe" é:
```
/relatorio?userId=4&de=2026-06-01&ate=2026-06-30
```

O problema é que o componente de relatório individual (`/relatorio`) **ignora o parâmetro `userId`** e mostra sempre os dados de `auth()->user()`. Resultado: o admin vê "Relatórios de Admin" com "Sem marcações neste período" em vez de ver os dados do funcionário.

Segundo o CLAUDE.md §9.1:
> "Disponível para o próprio funcionário (só os seus dados) e para o admin (qualquer funcionário)."

O admin tem permissão para ver o relatório de qualquer funcionário. A rota e o componente precisam de aceitar e respeitar o `userId` quando o utilizador autenticado é admin.

---

## RED — testes

Actualiza `tests/Feature/RelatorioIndividualTest.php`:

```php
// Correcção do drill-down
it('admin can view relatorio of any funcionario via userId parameter')
it('admin drill-down shows funcionario name in title, not admin name')
it('admin drill-down shows funcionario marcacoes, not admin marcacoes')
it('admin drill-down preserves date filters from relatorio geral')
it('funcionario cannot use userId parameter to view another user — ignored or 403')
it('funcionario without userId param sees own data as before')
it('invalid userId returns 404 or redirects to own relatorio')
it('userId of soft-deleted user returns 404')
```

Confirma que todos falham antes de implementar.

---

## GREEN — implementação

### 1. Actualizar a rota `/relatorio`

A rota precisa de aceitar um `userId` opcional como query parameter:

```php
// routes/web.php (ou onde estiver definida)
Route::get('/relatorio', [RelatorioController::class, 'index'])
    ->middleware(['auth', 'ensure.password.changed'])
    ->name('relatorio.individual');
```

A rota não muda — o `userId` já vem como query string. O que muda é o componente que o processa.

### 2. Actualizar o componente Livewire do Relatório Individual

No `mount()` do componente (ou equivalente):

```php
public function mount(): void
{
    $user = auth()->user();
    $requestedUserId = request()->query('userId');
    
    if ($requestedUserId) {
        if ($user->role === UserRole::Admin) {
            // Admin pode ver qualquer funcionário
            $this->targetUser = User::where('id', $requestedUserId)
                ->whereNull('deleted_at')
                ->firstOrFail(); // 404 se não existir ou estiver soft-deleted
        } else {
            // Funcionário não pode ver outros — ignorar o parâmetro, mostrar os seus
            $this->targetUser = $user;
        }
    } else {
        // Sem parâmetro — mostrar os próprios dados
        $this->targetUser = $user;
    }
    
    // Ler filtros de data da query string
    $this->dataInicio = request()->query('de')
        ? Carbon::parse(request()->query('de'))
        : now()->startOfMonth();
    $this->dataFim = request()->query('ate')
        ? Carbon::parse(request()->query('ate'))
        : now()->endOfMonth();
}
```

### 3. Usar `$this->targetUser` em vez de `auth()->user()` em TODO o componente

Procurar todas as referências a `auth()->user()` dentro do componente de relatório individual e substituir por `$this->targetUser`:

- Título da página: `"Relatório de {{ $this->targetUser->name }}"` (não "Relatório de Admin")
- Query de marcações: `Marcacao::doUtilizador($this->targetUser->id)->...`
- Totais e agregações: baseados no `$this->targetUser`
- DTOs e services: `RelatorioIndividualService::gerar($this->targetUser, ...)`

### 4. Título da página dinâmico

```php
// Na view Blade
<h1 class="text-2xl font-bold text-gray-900">
    Relatório de {{ $targetUser->name }}
</h1>
```

Quando o admin vê o relatório de um funcionário, o título mostra o nome do funcionário, não "Relatório de Admin".

### 5. Actualizar o link no Relatório Geral

No `RelatorioGeral` (Filament page), o link de cada linha deve:

**Renomear:** "Ver detalhe" → **"Ver relatório"** (verbo + objecto, PILAR-4)

**Gerar URL correcta:**
```php
// Na tabela Filament ou no componente Livewire do Relatório Geral
$url = route('relatorio.individual', [
    'userId' => $funcionario->id,
    'de'     => $this->dataInicio->format('Y-m-d'),
    'ate'    => $this->dataFim->format('Y-m-d'),
]);
```

Verificar que o link passa:
- `userId` — ID do funcionário da linha, **não** do admin
- `de` / `ate` — o mesmo período filtrado no relatório geral

### 6. Navegação de volta (breadcrumb ou link)

Quando o admin está a ver o relatório de um funcionário (via drill-down), adicionar um link de volta:

```html
@if($targetUser->id !== auth()->id())
    <a href="{{ route('filament.admin.pages.relatorio-geral') }}"
       class="text-sm text-orange-600 hover:text-orange-800 flex items-center gap-1 mb-4">
        ← Voltar ao relatório geral
    </a>
@endif
```

### 7. Segurança (PILAR-3) — verificações obrigatórias

- **Admin** pode ver qualquer `userId` de funcionário activo (não soft-deleted)
- **Funcionário** que tente usar `?userId=X` com X ≠ ao seu próprio ID → o parâmetro é ignorado, vê os seus dados. Alternativa aceitável: devolver 403. Escolher uma e ser consistente.
- `userId` com valor inexistente ou soft-deleted → **404** (via `firstOrFail()`)
- Nunca expor dados de um utilizador a outro utilizador não-admin
- Validar que `userId` é inteiro (`(int) request()->query('userId')`)

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação

- [ ] No Relatório Geral, o link diz **"Ver relatório"** (não "Ver detalhe")
- [ ] Clicar "Ver relatório" na linha do funcionário "Thiago" abre `/relatorio?userId=X&de=...&ate=...`
- [ ] A página mostra **"Relatório de Thiago"** (nome do funcionário, não do admin)
- [ ] Os dados exibidos são as marcações do **Thiago**, não do admin
- [ ] O período filtrado no Relatório Geral é passado para o Individual (mesmas datas)
- [ ] Link "← Voltar ao relatório geral" visível quando admin vê relatório de funcionário
- [ ] Funcionário acede a `/relatorio` sem `userId` → vê os seus próprios dados (comportamento inalterado)
- [ ] Funcionário acede a `/relatorio?userId=999` → vê os seus próprios dados (parâmetro ignorado) ou 403
- [ ] Admin acede a `/relatorio?userId=9999` (inexistente) → 404
- [ ] Admin acede a `/relatorio?userId=X` (soft-deleted) → 404
- [ ] Todos os testes existentes continuam verdes

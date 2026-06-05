# Prompt — Exportação PDF: extrato oficial de marcações

**Objetivo:** adicionar botão "Exportar PDF" nos relatórios individual e geral. O PDF é o extrato oficial das marcações — formato tabela limpa com dias, horas de cada marcação e totais. Sem fotos, sem texto de detalhes. Documento formal para arquivo ou entrega ao funcionário.
**Dependências:** Relatório Individual e Geral já implementados.
**Lê:** `PILAR-2-BOAS-PRATICAS.md` (jobs > 2s, eager loading), `PILAR-3-SEGURANCA.md` (URLs assinadas, retenção de ficheiros), `CLAUDE.md` §9.3.

---

## RED — testes

`tests/Feature/RelatorioPdfTest.php`:

```php
// --- Relatório Individual PDF ---
it('shows "Exportar PDF" button on relatorio individual page')
it('generates pdf for individual report of current month')
it('pdf contains company name in header')
it('pdf contains employee name and cargo')
it('pdf contains period (de/até) in header')
it('pdf contains emission date and time')
it('pdf contains table with columns: Data, Dia, Entrada, Início pausa, Fim pausa, Saída, Total')
it('pdf table lists each worked day with correct times in America/Fortaleza')
it('pdf shows "—" for missing marcacoes in incomplete days')
it('pdf footer shows totals: dias trabalhados, total horas, média diária')
it('pdf does NOT contain foto or detalhes text')
it('generates pdf sync when period <= 30 days')
it('dispatches job when period > 30 days')
it('funcionario can only export own pdf')
it('admin can export pdf for any funcionario')
it('pdf download url expires after 30 minutes')
it('expired pdf url returns 403')

// --- Relatório Geral PDF ---
it('shows "Exportar PDF" button on relatorio geral page')
it('geral pdf contains table: Funcionário, Cargo, Dias trabalhados, Total horas, Média diária')
it('geral pdf dispatches job when has > 1 funcionario')
it('geral pdf header contains company name, period, emission date')
it('geral pdf footer shows grand totals')
it('geral pdf blocked for non-admin with 403')

// --- Job ---
it('GerarRelatorioPdfJob has 3 retries and timeout 120s')
it('GerarRelatorioPdfJob logs failure to critical channel')
```

---

## GREEN — implementação

### 1. Views Blade para PDF (CSS inline, A4)

**`resources/views/pdf/extrato-individual.blade.php`:**

```
┌─────────────────────────────────────────────────────┐
│  [NOME DA EMPRESA]                                  │
│  Extrato de marcações                               │
│                                                     │
│  Funcionário: João Silva                            │
│  Cargo: Diretor                                     │
│  Período: 01/06/2026 a 30/06/2026                   │
│  Emitido em: 05/06/2026 às 14:30                    │
├─────────────────────────────────────────────────────┤
│                                                     │
│  Data       Dia   Entrada  Íni.Pausa  Fim Pausa  Saída   Total  │
│  ────────── ───── ──────── ────────── ────────── ──────  ─────  │
│  01/06/2026 Seg   09:00    12:30      13:30      18:00   7h 30m │
│  02/06/2026 Ter   08:45    12:00      13:00      17:45   8h 00m │
│  03/06/2026 Qua   09:15    —          —          —       —      │
│  ...                                                     │
│                                                     │
├─────────────────────────────────────────────────────┤
│  Dias trabalhados: 22                               │
│  Total de horas: 176h 30m                           │
│  Média diária: 8h 01m                               │
└─────────────────────────────────────────────────────┘
```

Regras do layout:
- **A4 portrait** (210mm × 297mm)
- **CSS inline** — dompdf não suporta ficheiros CSS externos de forma fiável
- Fonte: sans-serif (Arial/Helvetica), tamanho 10pt para tabela, 12pt para cabeçalho
- Margens: 15mm em todos os lados
- Tabela com borders finos (`border-collapse: collapse`, `border: 1px solid #ddd`)
- Header rows com fundo cinza claro (`#f3f4f6`)
- Linhas alternadas com fundo subtil (`#f9fafb`) para legibilidade
- Dias com marcações em falta: mostrar **"—"** nas colunas vazias, sem total
- Dias com inconsistências: assinalar com asterisco (*) e nota de rodapé
- Nome da empresa: ler de `config('app.name')` ou de uma config dedicada
- Todas as horas em **America/Fortaleza**

**`resources/views/pdf/extrato-geral.blade.php`:**

```
┌─────────────────────────────────────────────────────┐
│  [NOME DA EMPRESA]                                  │
│  Relatório geral de marcações                       │
│                                                     │
│  Período: 01/06/2026 a 30/06/2026                   │
│  Emitido em: 05/06/2026 às 14:30                    │
├─────────────────────────────────────────────────────┤
│                                                     │
│  Funcionário     Cargo     Dias    Total     Média  │
│  ────────────── ───────── ─────── ──────── ──────── │
│  João Silva      Diretor   22      176h 30m  8h 01m │
│  Maria Santos    Técnica   20      160h 00m  8h 00m │
│  ...                                                │
│                                                     │
├─────────────────────────────────────────────────────┤
│  Total: 2 funcionários · 42 dias · 336h 30m         │
└─────────────────────────────────────────────────────┘
```

### 2. Service `RelatorioPdfService`

```php
namespace App\Services;

class RelatorioPdfService
{
    public function gerarIndividual(User $user, CarbonImmutable $de, CarbonImmutable $ate): string
    {
        // Buscar marcações do período agrupadas por data_civil
        // Usar RelatorioIndividualService existente para reaproveitar lógica
        // Gerar PDF com dompdf
        // Guardar em storage: pdfs/relatorios/YYYYMMDD-HHMM-{user_id}-{hash}.pdf
        // Retornar o path do ficheiro
    }

    public function gerarGeral(CarbonImmutable $de, CarbonImmutable $ate, ?array $userIds): string
    {
        // Usar RelatorioGeralService existente
        // Gerar PDF com dompdf
        // Guardar em storage
        // Retornar o path do ficheiro
    }

    public function urlAssinada(string $path): string
    {
        // Para driver local: usar URL::signedRoute com expiração 30min
        // Para S3: usar Storage::temporaryUrl
        return URL::signedRoute('pdf.download', [
            'path' => encrypt($path),
        ], now()->addMinutes(30));
    }
}
```

### 3. Job assíncrono `GerarRelatorioPdfJob`

```php
class GerarRelatorioPdfJob implements ShouldQueue
{
    public int $tries = 3;
    public int $timeout = 120;
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly string $tipo,       // 'individual' | 'geral'
        public readonly int $requestedBy,   // user_id de quem pediu
        public readonly ?int $targetUserId, // para individual
        public readonly string $de,
        public readonly string $ate,
        public readonly ?array $userIds = null, // para geral filtrado
    ) {}

    public function handle(RelatorioPdfService $service): void
    {
        // Gerar PDF conforme tipo
        // Guardar path no cache ou notificar via DB/broadcast
        // Para notificação simples: gravar em tabela ou cache com chave
        // Cache::put("pdf:ready:{$this->requestedBy}:{hash}", $path, 3600);
    }

    public function failed(Throwable $e): void
    {
        Log::channel('critical')->error('PDF generation failed', [
            'job'       => static::class,
            'tipo'      => $this->tipo,
            'user_id'   => $this->requestedBy,
            'exception' => $e->getMessage(),
        ]);
    }
}
```

### 4. Decisão sync vs async

| Cenário | Modo | Razão |
|---|---|---|
| Individual ≤ 30 dias | **Sync** | Rápido, < 5s |
| Individual > 30 dias | **Async (job)** | Pode demorar |
| Geral (qualquer período) | **Async (job)** | Múltiplos funcionários, queries pesadas |

### 5. Rota de download

```php
// routes/web.php
Route::get('/pdf/download', function (Request $request) {
    if (!$request->hasValidSignature()) {
        abort(403, 'Link expirado. Gera o PDF novamente.');
    }

    $path = decrypt($request->query('path'));

    if (!Storage::exists($path)) {
        abort(404, 'Ficheiro não encontrado.');
    }

    return Storage::download($path);
})->name('pdf.download')->middleware('auth');
```

### 6. Botão "Exportar PDF" no Relatório Individual

Adicionar no componente Livewire do relatório individual, junto aos filtros ou abaixo do título:

```html
<button wire:click="exportarPdf"
        wire:loading.attr="disabled"
        wire:loading.class="opacity-50 cursor-wait"
        class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-300
               rounded-lg text-sm font-medium text-gray-700
               hover:bg-gray-50 transition-colors
               focus:outline-none focus:ring-2 focus:ring-orange-500/20">
    {{-- Ícone PDF --}}
    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
    </svg>
    <span wire:loading.remove wire:target="exportarPdf">Exportar PDF</span>
    <span wire:loading wire:target="exportarPdf">A gerar PDF…</span>
</button>
```

Posição: ao lado do botão "Filtrar", na mesma linha, alinhado à direita. Estilo secundário (border, fundo branco) para não competir com o filtro.

```php
// No componente Livewire
public function exportarPdf(): void
{
    $de = CarbonImmutable::parse($this->dataInicio);
    $ate = CarbonImmutable::parse($this->dataFim);
    $diffDays = $de->diffInDays($ate);

    if ($diffDays <= 30) {
        // Sync — gerar e redirecionar
        $service = app(RelatorioPdfService::class);
        $path = $service->gerarIndividual($this->targetUser, $de, $ate);
        $url = $service->urlAssinada($path);
        $this->redirect($url);
    } else {
        // Async — dispatch job + toast
        GerarRelatorioPdfJob::dispatch(
            'individual',
            auth()->id(),
            $this->targetUser->id,
            $de->toDateString(),
            $ate->toDateString(),
        );
        // Toast informativo
        session()->flash('message', 'O PDF está a ser gerado. Será disponibilizado em breve.');
        // Opção: polling Livewire para verificar quando está pronto
    }
}
```

### 7. Botão "Exportar PDF" no Relatório Geral (admin)

Mesmo padrão visual, mas **sempre async** (job):

```php
public function exportarPdfGeral(): void
{
    GerarRelatorioPdfJob::dispatch(
        'geral',
        auth()->id(),
        null,
        $this->dataInicio->toDateString(),
        $this->dataFim->toDateString(),
        $this->selectedFuncionarios, // array de IDs filtrados ou null para todos
    );

    // Toast + polling ou notificação
    $this->dispatch('notify', [
        'type' => 'info',
        'message' => 'O PDF do relatório geral está a ser gerado. Demora alguns segundos.',
    ]);
}
```

### 8. Limpeza automática de PDFs

No `app/Console/Kernel.php` ou `routes/console.php`:

```php
Schedule::call(function () {
    $directory = 'pdfs/relatorios';
    $files = Storage::files($directory);

    foreach ($files as $file) {
        if (Storage::lastModified($file) < now()->subDays(7)->timestamp) {
            Storage::delete($file);
        }
    }
})->daily()->description('Limpar PDFs com mais de 7 dias');
```

### 9. Notificação quando PDF async fica pronto

Abordagem simples sem WebSockets — **polling Livewire**:

```php
// No componente, propriedade que verifica periodicamente
#[Computed]
public function pdfPronto(): ?string
{
    $key = 'pdf:ready:' . auth()->id();
    return Cache::pull($key); // retorna a URL e limpa a chave
}
```

Na view:
```html
<div wire:poll.5s="checkPdfReady">
    @if($this->pdfPronto)
        <div class="bg-green-50 border border-green-200 rounded-lg p-4 flex items-center gap-3">
            <span class="text-green-800 text-sm">O PDF está pronto.</span>
            <a href="{{ $this->pdfPronto }}"
               class="inline-flex items-center gap-1 px-3 py-1.5 bg-green-600 text-white text-sm
                      font-medium rounded-lg hover:bg-green-700 transition-colors">
                Descarregar PDF
            </a>
        </div>
    @endif
</div>
```

O polling corre a cada 5s só enquanto há job pendente. Quando o PDF fica pronto, o job grava a URL no cache e o polling apanha-a.

---

## VALIDAR

```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --level=6
./vendor/bin/pest --parallel --coverage --min=80
```

---

## Critérios de aceitação

### PDF Individual
- [ ] Botão "Exportar PDF" visível no relatório individual
- [ ] PDF de 1 mês gerado em < 5s (sync)
- [ ] PDF contém: nome empresa, nome funcionário, cargo, período, data emissão
- [ ] Tabela com colunas: Data, Dia, Entrada, Início pausa, Fim pausa, Saída, Total
- [ ] Horas em America/Fortaleza
- [ ] Dias incompletos mostram "—" nas marcações em falta
- [ ] Rodapé com totais: dias trabalhados, total horas, média diária
- [ ] **Sem fotos, sem texto de detalhes** — apenas marcações e horas
- [ ] Funcionário só exporta o seu próprio
- [ ] Admin exporta de qualquer funcionário (via drill-down)
- [ ] URL de download expira em 30 min

### PDF Geral
- [ ] Botão "Exportar PDF" visível no relatório geral (admin)
- [ ] PDF gerado via job assíncrono
- [ ] Tabela com: Funcionário, Cargo, Dias trabalhados, Total horas, Média diária
- [ ] Rodapé com totais gerais
- [ ] Notificação quando PDF fica pronto (polling)
- [ ] Apenas admin pode exportar

### Infraestrutura
- [ ] PDFs guardados em `pdfs/relatorios/` com nome único
- [ ] Scheduler limpa PDFs > 7 dias
- [ ] Job com 3 retries, timeout 120s, backoff progressivo
- [ ] Falha do job registada no canal `critical`
- [ ] `barryvdh/laravel-dompdf` usado para geração
- [ ] Sem `Storage::disk()` hardcoded

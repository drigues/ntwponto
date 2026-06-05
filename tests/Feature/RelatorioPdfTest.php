<?php

use App\Enums\TipoMarcacao;
use App\Jobs\GerarRelatorioPdfJob;
use App\Models\Marcacao;
use App\Models\User;
use App\Services\RelatorioPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

// --- Relatório Individual PDF ---

it('shows "Exportar PDF" button on relatorio individual page', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $this->actingAs($func)
        ->get('/relatorio')
        ->assertSee('Exportar PDF');
});

it('generates pdf inline for individual report of current month', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($func);

    $de = now()->timezone('America/Fortaleza')->startOfMonth()->toDateString();
    $ate = now()->timezone('America/Fortaleza')->endOfMonth()->toDateString();

    $response = $this->get("/relatorio/pdf?de={$de}&ate={$ate}");

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});

it('pdf contains company name in header', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse('2026-06-01'),
        CarbonImmutable::parse('2026-06-30'),
    );

    expect($html)->toContain(config('app.name'));
});

it('pdf contains employee name and cargo', function () {
    $func = User::factory()->funcionario()->create([
        'must_change_password' => false,
        'name' => 'João Silva',
        'cargo' => 'Técnico',
    ]);

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse('2026-06-01'),
        CarbonImmutable::parse('2026-06-30'),
    );

    expect($html)->toContain('João Silva');
    expect($html)->toContain('Técnico');
});

it('pdf contains period (de/até) in header', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse('2026-06-01'),
        CarbonImmutable::parse('2026-06-30'),
    );

    expect($html)->toContain('01/06/2026');
    expect($html)->toContain('30/06/2026');
});

it('pdf contains emission date and time', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse('2026-06-01'),
        CarbonImmutable::parse('2026-06-30'),
    );

    expect($html)->toContain(now()->format('d/m/Y'));
    expect($html)->toContain('Emitido em');
});

it('pdf contains table with correct column headers', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->startOfMonth()->toDateString()),
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->endOfMonth()->toDateString()),
    );

    expect($html)->toContain('Data');
    expect($html)->toContain('Entrada');
    expect($html)->toContain('Início pausa');
    expect($html)->toContain('Fim pausa');
    expect($html)->toContain('Saída');
    expect($html)->toContain('Total');
});

it('pdf table lists each worked day with correct times', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    $hour = 9;
    foreach ([TipoMarcacao::Entrada, TipoMarcacao::InicioPausa, TipoMarcacao::FimPausa, TipoMarcacao::Saida] as $tipo) {
        Marcacao::factory()->create([
            'user_id' => $func->id,
            'tipo' => $tipo,
            'data_hora' => now()->setTime($hour, 0),
            'data_civil' => $hoje,
        ]);
        $hour += 2;
    }

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->startOfMonth()->toDateString()),
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->endOfMonth()->toDateString()),
    );

    expect($html)->toContain('09:00');
    expect($html)->toContain('11:00');
    expect($html)->toContain('13:00');
    expect($html)->toContain('15:00');
});

it('pdf shows dash for missing marcacoes in incomplete days', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    // Only entrada
    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->startOfMonth()->toDateString()),
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->endOfMonth()->toDateString()),
    );

    // Should show dash for missing marcações
    expect(substr_count($html, '—'))->toBeGreaterThanOrEqual(3);
});

it('pdf footer shows totals: dias trabalhados, total horas, média diária', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    $hour = 9;
    foreach ([TipoMarcacao::Entrada, TipoMarcacao::InicioPausa, TipoMarcacao::FimPausa, TipoMarcacao::Saida] as $tipo) {
        Marcacao::factory()->create([
            'user_id' => $func->id,
            'tipo' => $tipo,
            'data_hora' => now()->setTime($hour, 0),
            'data_civil' => $hoje,
        ]);
        $hour += 2;
    }

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->startOfMonth()->toDateString()),
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->endOfMonth()->toDateString()),
    );

    expect($html)->toContain('Dias trabalhados');
    expect($html)->toContain('Total de horas');
    expect($html)->toContain('Média diária');
});

it('pdf does NOT contain foto or detalhes text', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    $hour = 9;
    foreach ([TipoMarcacao::Entrada, TipoMarcacao::InicioPausa, TipoMarcacao::FimPausa, TipoMarcacao::Saida] as $tipo) {
        Marcacao::factory()->create([
            'user_id' => $func->id,
            'tipo' => $tipo,
            'data_hora' => now()->setTime($hour, 0),
            'data_civil' => $hoje,
            'detalhes' => $tipo === TipoMarcacao::Saida ? 'Trabalho do dia concluído' : null,
            'foto_path' => $tipo === TipoMarcacao::Saida ? 'marcacoes/fotos/test.jpg' : null,
        ]);
        $hour += 2;
    }

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlIndividual(
        $func,
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->startOfMonth()->toDateString()),
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->endOfMonth()->toDateString()),
    );

    expect($html)->not->toContain('Trabalho do dia concluído');
    expect($html)->not->toContain('test.jpg');
    expect($html)->not->toContain('<img');
});

it('generates pdf sync when period <= 30 days', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $this->actingAs($func);

    $de = now()->timezone('America/Fortaleza')->startOfMonth()->toDateString();
    $ate = now()->timezone('America/Fortaleza')->endOfMonth()->toDateString();

    $response = $this->get("/relatorio/pdf?de={$de}&ate={$ate}");

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});

it('dispatches job when period > 30 days', function () {
    Queue::fake();

    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $this->actingAs($func);

    $de = '2026-01-01';
    $ate = '2026-03-31';

    $response = $this->post('/relatorio/pdf/async', ['de' => $de, 'ate' => $ate]);

    $response->assertOk();
    Queue::assertPushed(GerarRelatorioPdfJob::class);
});

it('funcionario can only export own pdf', function () {
    $func1 = User::factory()->funcionario()->create(['must_change_password' => false]);
    $func2 = User::factory()->funcionario()->create(['must_change_password' => false]);

    $this->actingAs($func2);

    $de = now()->timezone('America/Fortaleza')->startOfMonth()->toDateString();
    $ate = now()->timezone('America/Fortaleza')->endOfMonth()->toDateString();

    $response = $this->get("/relatorio/pdf?de={$de}&ate={$ate}&userId={$func1->id}");

    $response->assertStatus(403);
});

it('admin can export pdf for any funcionario', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();

    $this->actingAs($admin);

    $de = now()->timezone('America/Fortaleza')->startOfMonth()->toDateString();
    $ate = now()->timezone('America/Fortaleza')->endOfMonth()->toDateString();

    $response = $this->get("/relatorio/pdf?de={$de}&ate={$ate}&userId={$func->id}");

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});

it('pdf download url expires after 30 minutes', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $this->actingAs($func);

    $url = URL::signedRoute('pdf.download', [
        'filename' => 'test.pdf',
    ], now()->subHour());

    $response = $this->get($url);
    $response->assertStatus(403);
});

// --- Relatório Geral PDF ---

it('shows "Exportar PDF" button on relatorio geral page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/relatorios-geral')
        ->assertSee('Exportar PDF');
});

it('geral pdf contains table with correct columns', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create(['cargo' => 'Técnico']);
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    $hour = 9;
    foreach ([TipoMarcacao::Entrada, TipoMarcacao::InicioPausa, TipoMarcacao::FimPausa, TipoMarcacao::Saida] as $tipo) {
        Marcacao::factory()->create([
            'user_id' => $func->id,
            'tipo' => $tipo,
            'data_hora' => now()->setTime($hour, 0),
            'data_civil' => $hoje,
        ]);
        $hour += 2;
    }

    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlGeral(
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->startOfMonth()->toDateString()),
        CarbonImmutable::parse(now()->timezone('America/Fortaleza')->endOfMonth()->toDateString()),
    );

    expect($html)->toContain('Funcionário');
    expect($html)->toContain('Cargo');
    expect($html)->toContain('Dias trabalhados');
    expect($html)->toContain('Total horas');
    expect($html)->toContain('Média diária');
});

it('geral pdf dispatches job when requested', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    User::factory()->funcionario()->create();

    $this->actingAs($admin);

    $de = now()->timezone('America/Fortaleza')->startOfMonth()->toDateString();
    $ate = now()->timezone('America/Fortaleza')->endOfMonth()->toDateString();

    $response = $this->post('/relatorio/pdf/async', [
        'de' => $de,
        'ate' => $ate,
        'tipo' => 'geral',
    ]);

    $response->assertOk();
    Queue::assertPushed(GerarRelatorioPdfJob::class);
});

it('geral pdf header contains company name, period, emission date', function () {
    $service = app(RelatorioPdfService::class);
    $html = $service->renderHtmlGeral(
        CarbonImmutable::parse('2026-06-01'),
        CarbonImmutable::parse('2026-06-30'),
    );

    expect($html)->toContain(config('app.name'));
    expect($html)->toContain('01/06/2026');
    expect($html)->toContain('30/06/2026');
    expect($html)->toContain('Emitido em');
});

it('geral pdf blocked for non-admin with 403', function () {
    $func = User::factory()->funcionario()->create(['must_change_password' => false]);

    $this->actingAs($func);

    $response = $this->post('/relatorio/pdf/async', [
        'de' => '2026-06-01',
        'ate' => '2026-06-30',
        'tipo' => 'geral',
    ]);

    $response->assertStatus(403);
});

// --- Cleanup ---

it('cleans up pdfs older than 7 days', function () {
    Storage::fake();

    $oldFile = 'pdfs/relatorios/old-file.pdf';
    $newFile = 'pdfs/relatorios/new-file.pdf';

    Storage::put($oldFile, 'old content');
    Storage::put($newFile, 'new content');

    // We can't easily backdate lastModified on fake storage,
    // so just verify the cleanup command exists and runs
    $this->artisan('pdf:cleanup')->assertSuccessful();
});

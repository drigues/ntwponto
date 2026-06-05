<?php

use App\Enums\TipoMarcacao;
use App\Livewire\RelatorioIndividual;
use App\Models\Marcacao;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

use function Pest\Livewire\livewire;

it('funcionario sees only own data', function () {
    $func1 = User::factory()->funcionario()->create();
    $func2 = User::factory()->funcionario()->create();

    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func1->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    Marcacao::factory()->create([
        'user_id' => $func2->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($func1);

    livewire(RelatorioIndividual::class)
        ->assertSee($func1->name)
        ->assertDontSee($func2->name);
});

it('admin sees data of any funcionario', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();

    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($admin);

    livewire(RelatorioIndividual::class, ['userId' => $func->id])
        ->assertSee($func->name);
});

it('defaults to current month when no filter provided', function () {
    $func = User::factory()->funcionario()->create();

    $hoje = now()->timezone('America/Fortaleza');
    $inicioMes = $hoje->startOfMonth()->toDateString();
    $fimMes = $hoje->endOfMonth()->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje->toDateString(),
    ]);

    $this->actingAs($func);

    $component = livewire(RelatorioIndividual::class);

    expect($component->get('de'))->toBe($inicioMes);
    expect($component->get('ate'))->toBe($fimMes);
});

it('lists each day with all marcacoes and computed hours', function () {
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);
    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::InicioPausa,
        'data_hora' => now()->setTime(12, 0),
        'data_civil' => $hoje,
    ]);
    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::FimPausa,
        'data_hora' => now()->setTime(13, 0),
        'data_civil' => $hoje,
    ]);
    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Saida,
        'data_hora' => now()->setTime(18, 0),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSee('09:00')
        ->assertSee('12:00')
        ->assertSee('13:00')
        ->assertSee('18:00')
        ->assertSee('8h 00m');
});

it('shows day as "em curso" when incomplete', function () {
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSee('Em curso');
});

it('flags day with missing intermediate marcacao', function () {
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    // Entrada + Saida without pausa — inconsistency
    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);
    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Saida,
        'data_hora' => now()->setTime(18, 0),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSee('Inconsistência');
});

it('marks days edited by admin', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
        'editado_por' => $admin->id,
        'editado_em' => now(),
    ]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSee('Editado');
});

it('aggregates totais: dias trabalhados, total horas, média diária', function () {
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza');
    $ontem = $hoje->copy()->subDay();

    // Day 1 — complete day: 9h work, 1h pause = 8h
    $baseOntem = now()->copy()->subDay();
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::Entrada, 'data_hora' => $baseOntem->copy()->setTime(9, 0), 'data_civil' => $ontem->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::InicioPausa, 'data_hora' => $baseOntem->copy()->setTime(12, 0), 'data_civil' => $ontem->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::FimPausa, 'data_hora' => $baseOntem->copy()->setTime(13, 0), 'data_civil' => $ontem->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::Saida, 'data_hora' => $baseOntem->copy()->setTime(18, 0), 'data_civil' => $ontem->toDateString()]);

    // Day 2 — complete day: 9h work, 1h pause = 8h
    $baseHoje = now()->copy();
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::Entrada, 'data_hora' => $baseHoje->copy()->setTime(9, 0), 'data_civil' => $hoje->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::InicioPausa, 'data_hora' => $baseHoje->copy()->setTime(12, 0), 'data_civil' => $hoje->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::FimPausa, 'data_hora' => $baseHoje->copy()->setTime(13, 0), 'data_civil' => $hoje->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::Saida, 'data_hora' => $baseHoje->copy()->setTime(18, 0), 'data_civil' => $hoje->toDateString()]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSee('2 dias')
        ->assertSee('16h 00m')
        ->assertSee('8h 00m');
});

// --- Drill-down from Relatório Geral ---

it('admin can view relatorio of any funcionario via userId query parameter', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/relatorio?userId='.$func->id)
        ->assertOk()
        ->assertSee($func->name);
});

it('admin drill-down shows funcionario name in title, not admin name', function () {
    $admin = User::factory()->admin()->create(['name' => 'Boss Admin']);
    $func = User::factory()->funcionario()->create(['name' => 'João Funcionário']);

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/relatorio?userId='.$func->id)
        ->assertOk()
        ->assertSeeHtml('Relatórios de João Funcionário');
});

it('admin drill-down shows funcionario marcacoes, not admin marcacoes', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);
    Marcacao::factory()->create([
        'user_id' => $admin->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(10, 0),
        'data_civil' => $hoje,
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/relatorio?userId='.$func->id)
        ->assertSee('09:00')
        ->assertDontSee('10:00');
});

it('admin drill-down preserves date filters from relatorio geral', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();

    $this->actingAs($admin);

    livewire(RelatorioIndividual::class, ['userId' => $func->id, 'de' => '2026-03-01', 'ate' => '2026-03-31'])
        ->assertSet('de', '2026-03-01')
        ->assertSet('ate', '2026-03-31');
});

it('funcionario cannot use userId parameter to view another user', function () {
    $func1 = User::factory()->funcionario()->create();
    $func2 = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func1->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->withoutVite()
        ->actingAs($func1)
        ->get('/relatorio?userId='.$func2->id)
        ->assertOk()
        ->assertSeeHtml('Relatórios de '.$func1->name);
});

it('funcionario without userId param sees own data as before', function () {
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->withoutVite()
        ->actingAs($func)
        ->get('/relatorio')
        ->assertOk()
        ->assertSee($func->name)
        ->assertSee('09:00');
});

it('admin with invalid userId returns 404', function () {
    $admin = User::factory()->admin()->create();

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/relatorio?userId=99999')
        ->assertNotFound();
});

it('admin with userId of soft-deleted user returns 404', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();
    $func->delete();

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/relatorio?userId='.$func->id)
        ->assertNotFound();
});

it('admin sees back link to relatorio geral when viewing funcionario', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/relatorio?userId='.$func->id)
        ->assertSee('Voltar ao relatório geral');
});

// --- PROBLEMA 2: Date inputs contrast ---

it('date inputs have text-gray-900 class for adequate contrast', function () {
    $func = User::factory()->funcionario()->create();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSeeHtml('text-gray-900')
        ->assertSeeHtml('id="de"')
        ->assertSeeHtml('id="ate"');
});

it('date inputs have border-gray-300 class for visible borders', function () {
    $func = User::factory()->funcionario()->create();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSeeHtml('border-gray-300');
});

it('date inputs have text-base class to prevent iOS zoom', function () {
    $func = User::factory()->funcionario()->create();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSeeHtml('text-base');
});

// --- PROBLEMA 3: Foto inline ---

it('displays foto as inline image when foto_path exists', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Storage::put('marcacoes/fotos/test.jpg', 'fake-image-content');

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Saida,
        'data_hora' => now()->setTime(18, 0),
        'data_civil' => $hoje,
        'foto_path' => 'marcacoes/fotos/test.jpg',
    ]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSeeHtml('<img')
        ->assertDontSee('Ver foto');
});

it('foto image has alt attribute with date', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Storage::put('marcacoes/fotos/test.jpg', 'fake-image-content');

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Saida,
        'data_hora' => now()->setTime(18, 0),
        'data_civil' => $hoje,
        'foto_path' => 'marcacoes/fotos/test.jpg',
    ]);

    $this->actingAs($func);

    $formattedDate = now()->timezone('America/Fortaleza')->format('d/m/Y');

    livewire(RelatorioIndividual::class)
        ->assertSeeHtml("alt=\"Foto da saída de {$formattedDate}\"");
});

it('foto image has loading lazy attribute', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Storage::put('marcacoes/fotos/test.jpg', 'fake-image-content');

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Saida,
        'data_hora' => now()->setTime(18, 0),
        'data_civil' => $hoje,
        'foto_path' => 'marcacoes/fotos/test.jpg',
    ]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSeeHtml('loading="lazy"');
});

it('foto links to full size image', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('America/Fortaleza')->toDateString();

    Storage::put('marcacoes/fotos/test.jpg', 'fake-image-content');

    $marcacao = Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Saida,
        'data_hora' => now()->setTime(18, 0),
        'data_civil' => $hoje,
        'foto_path' => 'marcacoes/fotos/test.jpg',
    ]);

    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->assertSeeHtml('target="_blank"');
});

// --- PROBLEMA 4: Edit/delete detalhes and foto ---

function createCompleteDayForUser(User $user, ?string $detalhes = null, ?string $fotoPath = null, ?string $dataCivil = null): void
{
    $dataCivil = $dataCivil ?? now()->timezone('America/Fortaleza')->toDateString();
    $base = now();

    Marcacao::factory()->create(['user_id' => $user->id, 'tipo' => TipoMarcacao::Entrada, 'data_hora' => $base->copy()->setTime(9, 0), 'data_civil' => $dataCivil]);
    Marcacao::factory()->create(['user_id' => $user->id, 'tipo' => TipoMarcacao::InicioPausa, 'data_hora' => $base->copy()->setTime(12, 0), 'data_civil' => $dataCivil]);
    Marcacao::factory()->create(['user_id' => $user->id, 'tipo' => TipoMarcacao::FimPausa, 'data_hora' => $base->copy()->setTime(13, 0), 'data_civil' => $dataCivil]);
    Marcacao::factory()->create([
        'user_id' => $user->id,
        'tipo' => TipoMarcacao::Saida,
        'data_hora' => $base->copy()->setTime(18, 0),
        'data_civil' => $dataCivil,
        'detalhes' => $detalhes,
        'foto_path' => $fotoPath,
    ]);
}

// Edit detalhes
it('allows employee to edit own saida detalhes on same day', function () {
    $func = User::factory()->funcionario()->create();
    createCompleteDayForUser($func, 'Texto original');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('guardarDetalhes', $saida->id, 'Texto actualizado')
        ->assertHasNoErrors();

    expect($saida->fresh()->detalhes)->toBe('Texto actualizado');
});

it('rejects edit of detalhes from a previous day', function () {
    $func = User::factory()->funcionario()->create();
    $ontem = now()->timezone('America/Fortaleza')->subDay()->toDateString();
    createCompleteDayForUser($func, 'Texto', null, $ontem);

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('guardarDetalhes', $saida->id, 'Novo texto')
        ->assertDispatched('notify', type: 'error');

    expect($saida->fresh()->detalhes)->toBe('Texto');
});

it('rejects edit of detalhes from another user', function () {
    $func1 = User::factory()->funcionario()->create();
    $func2 = User::factory()->funcionario()->create();
    createCompleteDayForUser($func1, 'Texto');

    $saida = Marcacao::where('user_id', $func1->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func2);

    livewire(RelatorioIndividual::class)
        ->call('guardarDetalhes', $saida->id, 'Hack')
        ->assertDispatched('notify', type: 'error');

    expect($saida->fresh()->detalhes)->toBe('Texto');
});

it('validates max 2000 chars on detalhes edit', function () {
    $func = User::factory()->funcionario()->create();
    createCompleteDayForUser($func, 'Texto');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('guardarDetalhes', $saida->id, str_repeat('a', 2001))
        ->assertHasErrors(['detalhesEditados']);
});

it('logs activity on detalhes edit', function () {
    $func = User::factory()->funcionario()->create();
    createCompleteDayForUser($func, 'Texto original');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('guardarDetalhes', $saida->id, 'Actualizado');

    $log = Activity::where('description', 'detalhes_updated')->first();
    expect($log)->not->toBeNull();
    expect($log->subject_id)->toBe($saida->id);
});

// Delete detalhes
it('allows employee to delete own saida detalhes on same day', function () {
    $func = User::factory()->funcionario()->create();
    createCompleteDayForUser($func, 'Texto para eliminar');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('eliminarDetalhes', $saida->id)
        ->assertHasNoErrors();

    expect($saida->fresh()->detalhes)->toBeNull();
});

it('sets detalhes to null on delete', function () {
    $func = User::factory()->funcionario()->create();
    createCompleteDayForUser($func, 'Texto');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('eliminarDetalhes', $saida->id);

    expect($saida->fresh()->detalhes)->toBeNull();
});

it('rejects delete of detalhes from previous day', function () {
    $func = User::factory()->funcionario()->create();
    $ontem = now()->timezone('America/Fortaleza')->subDay()->toDateString();
    createCompleteDayForUser($func, 'Texto', null, $ontem);

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('eliminarDetalhes', $saida->id)
        ->assertDispatched('notify', type: 'error');

    expect($saida->fresh()->detalhes)->toBe('Texto');
});

// Replace foto
it('allows employee to replace own saida foto on same day', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();

    Storage::put('marcacoes/fotos/old.jpg', 'old-content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/old.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    $novaFoto = UploadedFile::fake()->image('nova.jpg', 800, 600);

    livewire(RelatorioIndividual::class)
        ->set('fotoSubstituta', $novaFoto)
        ->call('substituirFoto', $saida->id)
        ->assertHasNoErrors();

    $saida->refresh();
    expect($saida->foto_path)->not->toBe('marcacoes/fotos/old.jpg');
    Storage::assertExists($saida->foto_path);
});

it('validates MIME real on foto replacement', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    createCompleteDayForUser($func, null, 'marcacoes/fotos/old.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    $fotoFalsa = UploadedFile::fake()->create('document.txt', 100, 'text/plain');

    livewire(RelatorioIndividual::class)
        ->set('fotoSubstituta', $fotoFalsa)
        ->call('substituirFoto', $saida->id)
        ->assertHasErrors(['fotoSubstituta']);
});

it('rejects foto larger than 5MB on replacement', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    createCompleteDayForUser($func, null, 'marcacoes/fotos/old.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    $fotoGrande = UploadedFile::fake()->image('grande.jpg')->size(6000);

    livewire(RelatorioIndividual::class)
        ->set('fotoSubstituta', $fotoGrande)
        ->call('substituirFoto', $saida->id)
        ->assertHasErrors(['fotoSubstituta']);
});

it('deletes old foto file from storage on replacement', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();

    Storage::put('marcacoes/fotos/old.jpg', 'old-content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/old.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    $novaFoto = UploadedFile::fake()->image('nova.jpg', 400, 300);

    livewire(RelatorioIndividual::class)
        ->set('fotoSubstituta', $novaFoto)
        ->call('substituirFoto', $saida->id);

    Storage::assertMissing('marcacoes/fotos/old.jpg');
});

it('rejects foto replacement from previous day', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    $ontem = now()->timezone('America/Fortaleza')->subDay()->toDateString();

    Storage::put('marcacoes/fotos/old.jpg', 'old-content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/old.jpg', $ontem);

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    $novaFoto = UploadedFile::fake()->image('nova.jpg', 400, 300);

    livewire(RelatorioIndividual::class)
        ->set('fotoSubstituta', $novaFoto)
        ->call('substituirFoto', $saida->id)
        ->assertDispatched('notify', type: 'error');

    expect($saida->fresh()->foto_path)->toBe('marcacoes/fotos/old.jpg');
});

it('logs activity on foto replacement', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();

    Storage::put('marcacoes/fotos/old.jpg', 'old-content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/old.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    $novaFoto = UploadedFile::fake()->image('nova.jpg', 400, 300);

    livewire(RelatorioIndividual::class)
        ->set('fotoSubstituta', $novaFoto)
        ->call('substituirFoto', $saida->id);

    $log = Activity::where('description', 'foto_replaced')->first();
    expect($log)->not->toBeNull();
    expect($log->subject_id)->toBe($saida->id);
});

// Delete foto
it('allows employee to delete own saida foto on same day', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();

    Storage::put('marcacoes/fotos/test.jpg', 'content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/test.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('eliminarFoto', $saida->id)
        ->assertHasNoErrors();

    expect($saida->fresh()->foto_path)->toBeNull();
});

it('removes foto file from storage on delete', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();

    Storage::put('marcacoes/fotos/test.jpg', 'content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/test.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('eliminarFoto', $saida->id);

    Storage::assertMissing('marcacoes/fotos/test.jpg');
});

it('sets foto_path to null on delete', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();

    Storage::put('marcacoes/fotos/test.jpg', 'content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/test.jpg');

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('eliminarFoto', $saida->id);

    expect($saida->fresh()->foto_path)->toBeNull();
});

it('rejects foto delete from previous day', function () {
    Storage::fake();
    $func = User::factory()->funcionario()->create();
    $ontem = now()->timezone('America/Fortaleza')->subDay()->toDateString();

    Storage::put('marcacoes/fotos/test.jpg', 'content');
    createCompleteDayForUser($func, null, 'marcacoes/fotos/test.jpg', $ontem);

    $saida = Marcacao::where('user_id', $func->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func);

    livewire(RelatorioIndividual::class)
        ->call('eliminarFoto', $saida->id)
        ->assertDispatched('notify', type: 'error');

    expect($saida->fresh()->foto_path)->toBe('marcacoes/fotos/test.jpg');
});

it('rejects foto delete from another user', function () {
    Storage::fake();
    $func1 = User::factory()->funcionario()->create();
    $func2 = User::factory()->funcionario()->create();

    Storage::put('marcacoes/fotos/test.jpg', 'content');
    createCompleteDayForUser($func1, null, 'marcacoes/fotos/test.jpg');

    $saida = Marcacao::where('user_id', $func1->id)->where('tipo', TipoMarcacao::Saida)->first();
    $this->actingAs($func2);

    livewire(RelatorioIndividual::class)
        ->call('eliminarFoto', $saida->id)
        ->assertDispatched('notify', type: 'error');

    expect($saida->fresh()->foto_path)->toBe('marcacoes/fotos/test.jpg');
});

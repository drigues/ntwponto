<?php

use App\Enums\TipoMarcacao;
use App\Models\Marcacao;
use App\Models\User;

// --- Access ---

it('blocks non-admin from accessing dashboard with 403', function () {
    $func = User::factory()->funcionario()->create();

    $this->actingAs($func)
        ->get('/admin')
        ->assertForbidden();
});

it('admin can access dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

// --- Widget: total de funcionários ---

it('displays total active funcionarios count', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->funcionario()->count(3)->create();

    $response = $this->actingAs($admin)->get('/admin');
    $response->assertSee('Funcionários');

    $content = $response->getContent();
    expect($content)->toContain('fi-wi-stats-overview-stat-value');
    // The stat value "3" is rendered inside a stats overview value div
    expect(preg_match('/fi-wi-stats-overview-stat-value[^>]*>\s*3\s*</', $content))->toBe(1);
});

it('does not count soft-deleted funcionarios', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->funcionario()->count(2)->create();
    $deleted = User::factory()->funcionario()->create();
    $deleted->delete();

    $response = $this->actingAs($admin)->get('/admin');
    $content = $response->getContent();

    // First stat (Funcionários) should show 2
    expect(preg_match('/fi-wi-stats-overview-stat-value[^>]*>\s*2\s*</', $content))->toBe(1);
});

it('does not count admin users in funcionarios count', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();
    User::factory()->funcionario()->count(2)->create();

    $response = $this->actingAs($admin)->get('/admin');
    $content = $response->getContent();

    expect(preg_match('/fi-wi-stats-overview-stat-value[^>]*>\s*2\s*</', $content))->toBe(1);
});

// --- Widget: presença do dia ---

it('lists funcionarios who registered entrada today', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create(['name' => 'João Presente']);
    $hoje = now()->timezone('Europe/Lisbon')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(8, 30),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSee('João Presente')
        ->assertSee('Presentes');
});

it('lists funcionarios who have NOT registered entrada today', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->funcionario()->create(['name' => 'Maria Ausente']);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSee('Maria Ausente')
        ->assertSee('Ausentes');
});

it('shows correct hora de entrada for each present funcionario', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('Europe/Lisbon')->toDateString();

    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(8, 15),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSee('08:15');
});

it('shows status of each present funcionario — em curso or dia concluido', function () {
    $admin = User::factory()->admin()->create();
    $hoje = now()->timezone('Europe/Lisbon')->toDateString();

    $working = User::factory()->funcionario()->create(['name' => 'Trabalhador']);
    Marcacao::factory()->create([
        'user_id' => $working->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(8, 0),
        'data_civil' => $hoje,
    ]);

    $done = User::factory()->funcionario()->create(['name' => 'Concluido']);
    $hour = 8;
    foreach ([TipoMarcacao::Entrada, TipoMarcacao::InicioPausa, TipoMarcacao::FimPausa, TipoMarcacao::Saida] as $tipo) {
        Marcacao::factory()->create([
            'user_id' => $done->id,
            'tipo' => $tipo,
            'data_hora' => now()->setTime($hour, 0),
            'data_civil' => $hoje,
        ]);
        $hour++;
    }

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSee('A trabalhar')
        ->assertSee('Dia concluído');
});

it('handles day with zero marcacoes — all absent', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->funcionario()->count(2)->create();

    $response = $this->actingAs($admin)->get('/admin');
    $response->assertSee('Ausentes');

    $content = $response->getContent();
    // Presentes stat should show 0
    expect(preg_match('/fi-wi-stats-overview-stat-value[^>]*>\s*0\s*</', $content))->toBe(1);
});

// --- Widget: horas da semana ---

it('shows total hours worked per funcionario for current week', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();

    $hoje = now()->timezone('Europe/Lisbon');
    $monday = $hoje->startOfWeek();

    // Complete day on Monday: 9h - 1h pause = 8h
    $base = $monday->copy();
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::Entrada, 'data_hora' => $base->copy()->setTime(9, 0), 'data_civil' => $base->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::InicioPausa, 'data_hora' => $base->copy()->setTime(12, 0), 'data_civil' => $base->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::FimPausa, 'data_hora' => $base->copy()->setTime(13, 0), 'data_civil' => $base->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func->id, 'tipo' => TipoMarcacao::Saida, 'data_hora' => $base->copy()->setTime(18, 0), 'data_civil' => $base->toDateString()]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSee('Horas da semana')
        ->assertSee($func->name);
});

it('shows 0h for funcionarios with no marcacoes this week', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->funcionario()->create(['name' => 'Sem Horas']);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSee('Sem Horas')
        ->assertSee('0h 00m');
});

it('handles incomplete days without crashing', function () {
    $admin = User::factory()->admin()->create();
    $func = User::factory()->funcionario()->create();
    $hoje = now()->timezone('Europe/Lisbon')->toDateString();

    // Only entrada, no saida
    Marcacao::factory()->create([
        'user_id' => $func->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now()->setTime(9, 0),
        'data_civil' => $hoje,
    ]);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

it('orders funcionarios by total hours descending', function () {
    $admin = User::factory()->admin()->create();

    $hoje = now()->timezone('Europe/Lisbon');
    $monday = $hoje->startOfWeek();
    $base = $monday->copy();

    // Func1: 8h on Monday
    $func1 = User::factory()->funcionario()->create(['name' => 'Mais Horas']);
    Marcacao::factory()->create(['user_id' => $func1->id, 'tipo' => TipoMarcacao::Entrada, 'data_hora' => $base->copy()->setTime(9, 0), 'data_civil' => $base->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func1->id, 'tipo' => TipoMarcacao::InicioPausa, 'data_hora' => $base->copy()->setTime(12, 0), 'data_civil' => $base->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func1->id, 'tipo' => TipoMarcacao::FimPausa, 'data_hora' => $base->copy()->setTime(13, 0), 'data_civil' => $base->toDateString()]);
    Marcacao::factory()->create(['user_id' => $func1->id, 'tipo' => TipoMarcacao::Saida, 'data_hora' => $base->copy()->setTime(18, 0), 'data_civil' => $base->toDateString()]);

    // Func2: 0h
    User::factory()->funcionario()->create(['name' => 'Menos Horas']);

    $response = $this->actingAs($admin)->get('/admin');
    $content = $response->getContent();

    $posMore = strpos($content, 'Mais Horas');
    $posLess = strpos($content, 'Menos Horas');

    // "Mais Horas" should appear before "Menos Horas" in the weekly table
    expect($posMore)->toBeLessThan($posLess);
});

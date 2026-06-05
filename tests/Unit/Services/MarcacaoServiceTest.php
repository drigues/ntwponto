<?php

use App\Enums\TipoMarcacao;
use App\Exceptions\SequenciaInvalidaException;
use App\Models\Marcacao;
use App\Models\User;
use App\Services\MarcacaoService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;

beforeEach(function () {
    $this->service = app(MarcacaoService::class);
    $this->user = User::factory()->funcionario()->create();
});

it('registers entrada when no marcacoes today', function () {
    $marcacao = $this->service->registar(
        $this->user,
        TipoMarcacao::Entrada,
    );

    expect($marcacao)->toBeInstanceOf(Marcacao::class);
    expect($marcacao->tipo)->toBe(TipoMarcacao::Entrada);
    expect($marcacao->user_id)->toBe($this->user->id);
    expect($marcacao->gps_indisponivel)->toBeTrue();
});

it('rejects entrada when already exists today', function () {
    $this->service->registar($this->user, TipoMarcacao::Entrada);

    $this->service->registar($this->user, TipoMarcacao::Entrada);
})->throws(SequenciaInvalidaException::class);

it('registers inicio_pausa only after entrada', function () {
    $this->service->registar($this->user, TipoMarcacao::Entrada);

    $marcacao = $this->service->registar(
        $this->user,
        TipoMarcacao::InicioPausa,
    );

    expect($marcacao->tipo)->toBe(TipoMarcacao::InicioPausa);
});

it('registers fim_pausa only after inicio_pausa', function () {
    $this->service->registar($this->user, TipoMarcacao::Entrada);
    $this->service->registar($this->user, TipoMarcacao::InicioPausa);

    $marcacao = $this->service->registar(
        $this->user,
        TipoMarcacao::FimPausa,
    );

    expect($marcacao->tipo)->toBe(TipoMarcacao::FimPausa);
});

it('registers saida only after fim_pausa', function () {
    $this->service->registar($this->user, TipoMarcacao::Entrada);
    $this->service->registar($this->user, TipoMarcacao::InicioPausa);
    $this->service->registar($this->user, TipoMarcacao::FimPausa);

    $marcacao = $this->service->registar(
        $this->user,
        TipoMarcacao::Saida,
    );

    expect($marcacao->tipo)->toBe(TipoMarcacao::Saida);
});

it('rejects out-of-order sequence in any combination', function () {
    // inicio_pausa without entrada
    $this->service->registar($this->user, TipoMarcacao::InicioPausa);
})->throws(SequenciaInvalidaException::class);

it('stores latitude and longitude when provided', function () {
    $marcacao = $this->service->registar(
        $this->user,
        TipoMarcacao::Entrada,
        latitude: 38.7223340,
        longitude: -9.1393366,
    );

    expect((float) $marcacao->latitude)->toBe(38.722334);
    expect((float) $marcacao->longitude)->toBe(-9.1393366);
    expect($marcacao->gps_indisponivel)->toBeFalse();
});

it('marks gps_indisponivel when coords are null', function () {
    $marcacao = $this->service->registar(
        $this->user,
        TipoMarcacao::Entrada,
    );

    expect($marcacao->latitude)->toBeNull();
    expect($marcacao->longitude)->toBeNull();
    expect($marcacao->gps_indisponivel)->toBeTrue();
});

it('uses America/Fortaleza to define data civil', function () {
    // America/Fortaleza is UTC-3 (no DST)
    // 02:30 UTC on Jul 1 = 23:30 Jun 30 in Fortaleza (previous day)
    $lateNightUtc = CarbonImmutable::create(2026, 7, 1, 2, 30, 0, 'UTC');

    $this->travelTo($lateNightUtc);

    $marcacao = $this->service->registar(
        $this->user,
        TipoMarcacao::Entrada,
    );

    // 02:30 UTC = 23:30 Fortaleza = still Jun 30
    expect($marcacao->data_civil)->toBe('2026-06-30');
});

it('enforces unique (user_id, tipo, data_civil)', function () {
    $this->service->registar($this->user, TipoMarcacao::Entrada);

    // Try to insert a duplicate directly via model to test DB constraint
    Marcacao::create([
        'user_id' => $this->user->id,
        'tipo' => TipoMarcacao::Entrada,
        'data_hora' => now(),
        'data_civil' => now()->timezone('America/Fortaleza')->toDateString(),
        'gps_indisponivel' => true,
    ]);
})->throws(QueryException::class);

<?php

use App\Exceptions\CannotDeriveNuredException;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Usuario;
use App\Services\NuredGeneratorService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('genera códigos NURED padre secuenciales dentro del año', function () {
    Carbon::setTestNow('2026-08-28 10:00:00');

    try {
        $service = new NuredGeneratorService;

        expect($service->generarPadre())->toBe('30101260001')
            ->and($service->generarPadre())->toBe('30101260002')
            ->and($service->generarPadre())->toBe('30101260003');
    } finally {
        Carbon::setTestNow();
    }
});

it('reinicia el correlativo en cada año', function () {
    $service = new NuredGeneratorService;

    Carbon::setTestNow('2026-12-31 23:59:00');
    $service->generarPadre();
    Carbon::setTestNow();

    Carbon::setTestNow('2027-01-01 00:00:01');
    try {
        expect($service->generarPadre())->toBe('30101270001');
    } finally {
        Carbon::setTestNow();
    }
});

it('usa el código geográfico configurado', function () {
    config(['nured.codigo_geografico' => '12345']);

    Carbon::setTestNow('2026-08-28 10:00:00');

    try {
        expect((new NuredGeneratorService)->generarPadre())->toBe('12345260001');
    } finally {
        Carbon::setTestNow();
    }
});

it('amplía el correlativo principal cuando supera 9999', function () {
    Carbon::setTestNow('2026-08-28 10:00:00');

    try {
        DB::table('nured_sequences')->insert([
            'anio' => 2026,
            'correlativo' => 9999,
        ]);

        expect((new NuredGeneratorService)->generarPadre())->toBe('301012610000');
    } finally {
        Carbon::setTestNow();
    }
});

it('genera NURED hijo derivado correlativo del padre', function () {
    $reglamento = Reglamento::factory()->create();
    $estado = CatalogoEstado::factory()->create();
    $usuario = Usuario::factory()->create();
    $service = new NuredGeneratorService;

    Carbon::setTestNow('2026-08-28 10:00:00');
    $padreCode = $service->generarPadre();
    Carbon::setTestNow();

    $padre = Expediente::create([
        'nured_code' => $padreCode,
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $reglamento->id,
        'estado_actual_id' => $estado->id,
        'creado_por' => $usuario->id,
    ]);

    $hijo1 = $service->generarHijo($padre->id);
    expect($hijo1)->toBe($padreCode.'-01');

    Expediente::create([
        'nured_code' => $hijo1,
        'expediente_padre_id' => $padre->id,
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $reglamento->id,
        'estado_actual_id' => $estado->id,
        'creado_por' => $usuario->id,
    ]);

    expect($service->generarHijo($padre->id))->toBe($padreCode.'-02');
});

it('amplía el correlativo de hijos cuando supera 99', function () {
    $reglamento = Reglamento::factory()->create();
    $estado = CatalogoEstado::factory()->create();
    $usuario = Usuario::factory()->create();
    $service = new NuredGeneratorService;

    Carbon::setTestNow('2026-08-28 10:00:00');
    $padreCode = $service->generarPadre();
    Carbon::setTestNow();

    $padre = Expediente::create([
        'nured_code' => $padreCode,
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $reglamento->id,
        'estado_actual_id' => $estado->id,
        'creado_por' => $usuario->id,
    ]);

    foreach (range(1, 99) as $numero) {
        Expediente::create([
            'nured_code' => $padreCode.'-'.str_pad((string) $numero, 2, '0', STR_PAD_LEFT),
            'expediente_padre_id' => $padre->id,
            'via' => 'INGRESO_VERBAL',
            'reglamento_id' => $reglamento->id,
            'estado_actual_id' => $estado->id,
            'creado_por' => $usuario->id,
        ]);
    }

    expect($service->generarHijo($padre->id))->toBe($padreCode.'-100');
});

it('no permite derivar un NURED de un expediente ya derivado (RN-10)', function () {
    $reglamento = Reglamento::factory()->create();
    $estado = CatalogoEstado::factory()->create();
    $usuario = Usuario::factory()->create();
    $service = new NuredGeneratorService;

    Carbon::setTestNow('2026-08-28 10:00:00');
    $padreCode = $service->generarPadre();
    Carbon::setTestNow();

    $padre = Expediente::create([
        'nured_code' => $padreCode,
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $reglamento->id,
        'estado_actual_id' => $estado->id,
        'creado_por' => $usuario->id,
    ]);

    $hijo = Expediente::create([
        'nured_code' => $service->generarHijo($padre->id),
        'expediente_padre_id' => $padre->id,
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $reglamento->id,
        'estado_actual_id' => $estado->id,
        'creado_por' => $usuario->id,
    ]);

    expect(fn () => $service->generarHijo($hijo->id))
        ->toThrow(CannotDeriveNuredException::class)
        ->and(Expediente::count())->toBe(2);
});

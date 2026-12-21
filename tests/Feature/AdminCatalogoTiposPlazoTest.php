<?php

use App\Models\CatalogoEstado;
use App\Models\CatalogoTipoPlazo;
use App\Models\ParametroPlazo;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\RolSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolSeeder::class);
});

function ctpUsuario(string $codigoRol, bool $activo = true): Usuario
{
    $rol = Rol::where('codigo', $codigoRol)->firstOrFail();

    return Usuario::factory()->create(['rol_id' => $rol->id, 'activo' => $activo]);
}

it('siembra los ocho tipos base con sus estados y crea las claves foráneas por código', function () {
    expect(CatalogoTipoPlazo::count())->toBe(8);

    $evaluacion = CatalogoTipoPlazo::where('codigo', 'EVALUACION')->firstOrFail();
    $descargos = CatalogoTipoPlazo::where('codigo', 'DESCARGOS')->firstOrFail();

    expect($evaluacion->estado?->codigo)->toBe('EN_EVALUACION')
        ->and($descargos->estado)->toBeNull()
        ->and(CatalogoTipoPlazo::whereNull('estado_id')->count())->toBe(1);

    foreach ([['parametros_plazo', 'tipo_plazo'], ['catalogo_actuados', 'abre_tipo_plazo']] as [$tabla, $columna]) {
        $llaves = DB::select(
            'SELECT REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$tabla, $columna]
        );

        expect($llaves)->toHaveCount(1)
            ->and($llaves[0]->REFERENCED_TABLE_NAME)->toBe('catalogo_tipos_plazo')
            ->and($llaves[0]->REFERENCED_COLUMN_NAME)->toBe('codigo');
    }
});

it('exige un ADMIN activo para consultar y mutar el catálogo de tipos de plazo', function () {
    $this->getJson('/api/admin/catalogo-tipos-plazo')->assertUnauthorized();

    Sanctum::actingAs(ctpUsuario(Rol::CODIGO_TECNICO));
    $this->getJson('/api/admin/catalogo-tipos-plazo')->assertForbidden();

    Sanctum::actingAs(ctpUsuario(Rol::CODIGO_ADMIN, false));
    $this->getJson('/api/admin/catalogo-tipos-plazo')->assertForbidden();
});

it('devuelve el catálogo con nombres y excluye los tipos inactivos de nuevas configuraciones', function () {
    $admin = ctpUsuario(Rol::CODIGO_ADMIN);
    $reglamento = Reglamento::factory()->create();
    ParametroPlazo::create([
        'reglamento_id' => $reglamento->id,
        'tipo_plazo' => 'EVALUACION',
        'modo_calculo' => ParametroPlazo::MODO_DIAS_HABILES,
        'dias_habiles' => 5,
        'activo' => true,
    ]);
    CatalogoTipoPlazo::where('codigo', 'DESCARGOS')->update(['activo' => false]);

    Sanctum::actingAs($admin);

    $catalogo = $this->getJson('/api/admin/catalogo-tipos-plazo')->assertOk()->json('data');
    expect($catalogo)->toHaveCount(8)
        ->and(collect($catalogo)->firstWhere('codigo', 'EVALUACION')['nombre'])->toBe('Evaluación / Admisibilidad');

    $parametros = $this->getJson("/api/admin/parametros-plazo?reglamento_id={$reglamento->id}")->assertOk()->json();
    expect($parametros['data'][0]['tipo_plazo_nombre'])->toBe('Evaluación / Admisibilidad')
        ->and(collect($parametros['tipos_plazo'])->pluck('codigo'))->not->toContain('DESCARGOS')
        ->and($parametros['tipos_plazo'][0])->toHaveKeys(['codigo', 'nombre']);
});

it('rechaza códigos inventados o inactivos al crear parámetros de plazo', function () {
    $reglamento = Reglamento::factory()->create();
    Sanctum::actingAs(ctpUsuario(Rol::CODIGO_ADMIN));

    $base = [
        'reglamento_id' => $reglamento->id,
        'modo_calculo' => ParametroPlazo::MODO_DIAS_HABILES,
        'dias_habiles' => 5,
        'activo' => true,
    ];

    $this->postJson('/api/admin/parametros-plazo', $base + ['tipo_plazo' => 'INVENTADO'])
        ->assertUnprocessable()->assertJsonValidationErrors('tipo_plazo');

    CatalogoTipoPlazo::where('codigo', 'DESCARGOS')->update(['activo' => false]);
    $this->postJson('/api/admin/parametros-plazo', $base + ['tipo_plazo' => 'DESCARGOS'])
        ->assertUnprocessable()->assertJsonValidationErrors('tipo_plazo');
});

it('no permite cambiar códigos técnicos ni eliminar tipos referenciados, pero sí desactivarlos', function () {
    $reglamento = Reglamento::factory()->create();
    $parametro = ParametroPlazo::create([
        'reglamento_id' => $reglamento->id,
        'tipo_plazo' => 'EVALUACION',
        'modo_calculo' => ParametroPlazo::MODO_DIAS_HABILES,
        'dias_habiles' => 5,
        'activo' => true,
    ]);
    $tipo = CatalogoTipoPlazo::where('codigo', 'EVALUACION')->firstOrFail();
    Sanctum::actingAs(ctpUsuario(Rol::CODIGO_ADMIN));

    $this->putJson("/api/admin/catalogo-tipos-plazo/{$tipo->id}", ['codigo' => 'OTRO'])
        ->assertUnprocessable()->assertJsonValidationErrors('codigo');

    $this->deleteJson("/api/admin/catalogo-tipos-plazo/{$tipo->id}")
        ->assertUnprocessable()->assertJsonValidationErrors('tipo_plazo');

    $this->putJson("/api/admin/catalogo-tipos-plazo/{$tipo->id}", ['activo' => false])
        ->assertOk()->assertJsonPath('data.activo', false);

    expect($tipo->fresh()->activo)->toBeFalse()
        ->and($parametro->fresh()->tipo_plazo)->toBe('EVALUACION')
        ->and(CatalogoTipoPlazo::where('codigo', 'EVALUACION')->exists())->toBeTrue();
});

it('no permite modificar el código técnico de un estado', function () {
    $estado = CatalogoEstado::where('codigo', 'EN_EVALUACION')->firstOrFail();
    Sanctum::actingAs(ctpUsuario(Rol::CODIGO_ADMIN));

    $this->putJson("/api/admin/catalogo-estados/{$estado->id}", [
        'codigo' => 'OTRO',
        'nombre' => 'En evaluación',
    ])->assertUnprocessable()->assertJsonValidationErrors('codigo');

    $this->putJson("/api/admin/catalogo-estados/{$estado->id}", [
        'codigo' => 'EN_EVALUACION',
        'nombre' => 'En evaluación (renombrado)',
    ])->assertOk();

    expect($estado->fresh()->codigo)->toBe('EN_EVALUACION')
        ->and($estado->fresh()->nombre)->toBe('En evaluación (renombrado)');
});

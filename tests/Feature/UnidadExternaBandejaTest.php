<?php

use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\TransferenciaUnidad;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Services\TransferenciaUnidadService;
use Laravel\Sanctum\Sanctum;

/**
 * Semilla de la bandeja de la unidad externa: roles, unidades (Control y
 * Fiscalización más dos externas), usuarios de cada unidad y estados.
 *
 * @return array<string, mixed>
 */
function ubeSemilla(): array
{
    $rolEncargada = Rol::factory()->create(['codigo' => Rol::CODIGO_ENCARGADA]);
    $rolTecnico = Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO]);
    $rolFuncionario = Rol::factory()->create(['codigo' => Rol::CODIGO_FUNCIONARIO_TRANSPARENCIA]);
    $rolVentanilla = Rol::factory()->create(['codigo' => Rol::CODIGO_VENTANILLA]);

    $ac022 = Reglamento::factory()->create(['codigo' => 'AC_022_2018']);
    $evaluacion = CatalogoEstado::factory()->create(['codigo' => 'EN_EVALUACION']);
    $remitido = CatalogoEstado::factory()->create([
        'codigo' => TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA,
    ]);

    $unidadControl = Unidad::firstOrCreate(
        ['codigo' => Unidad::CODIGO_CONTROL],
        ['nombre' => 'Control y Fiscalización', 'tipo' => Unidad::TIPO_CONTROL_Y_FISCALIZACION],
    );
    $unidadTransparencia = Unidad::firstOrCreate(
        ['codigo' => 'TRANSPARENCIA'],
        ['nombre' => 'Unidad de Transparencia', 'tipo' => Unidad::TIPO_TRANSPARENCIA],
    );
    $unidadRepresentacion = Unidad::firstOrCreate(
        ['codigo' => 'REPRESENTACION_DISTRITAL'],
        ['nombre' => 'Representación Distrital', 'tipo' => Unidad::TIPO_REPRESENTACION_DISTRITAL],
    );

    $encargada = Usuario::factory()->create(['rol_id' => $rolEncargada->id]);
    $tecnico = Usuario::factory()->create(['rol_id' => $rolTecnico->id]);
    $funcionario = Usuario::factory()->deUnidad('TRANSPARENCIA')->create(['rol_id' => $rolFuncionario->id]);
    $ventanillaRd = Usuario::factory()->deUnidad('REPRESENTACION_DISTRITAL')->create(['rol_id' => $rolVentanilla->id]);

    return [
        'ac022' => $ac022,
        'evaluacion' => $evaluacion,
        'remitido' => $remitido,
        'unidadControl' => $unidadControl,
        'unidadTransparencia' => $unidadTransparencia,
        'unidadRepresentacion' => $unidadRepresentacion,
        'encargada' => $encargada,
        'tecnico' => $tecnico,
        'funcionario' => $funcionario,
        'ventanillaRd' => $ventanillaRd,
    ];
}

function ubeExpediente(array $s, string $sufijo): Expediente
{
    return Expediente::create([
        'nurej_code' => 'UBE-'.fake()->unique()->numberBetween(100000, 999999).'-'.$sufijo,
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $s['ac022']->id,
        'estado_actual_id' => $s['evaluacion']->id,
        'resumen_hechos' => 'Causa de prueba para la bandeja de la unidad externa.',
        'fecha_ingreso' => now(),
        'creado_por' => $s['tecnico']->id,
    ]);
}

/**
 * Registra la transferencia REMISION (sin actuado: esta suite prueba el
 * lado de lectura de la bandeja, los mecanismos CTR-04/05 ya tienen su
 * suite en TransferenciaUnidadesTest).
 */
function ubeRemitirA(Expediente $expediente, array $s, Unidad $destino): TransferenciaUnidad
{
    $transferencia = TransferenciaUnidad::create([
        'expediente_id' => $expediente->id,
        'unidad_id' => $destino->id,
        'tipo' => TransferenciaUnidadService::TIPO_REMISION,
        'actuado_id' => null,
        'motivo' => 'Remisión de prueba hacia la unidad externa receptora (RF-05).',
        'fecha' => now(),
        'estado_previo_id' => $s['evaluacion']->id,
    ]);

    $expediente->update(['estado_actual_id' => $s['remitido']->id]);

    return $transferencia;
}

function ubeRegistrarRecepcion(Expediente $expediente, array $s, Unidad $origen): void
{
    TransferenciaUnidad::create([
        'expediente_id' => $expediente->id,
        'unidad_id' => $origen->id,
        'tipo' => TransferenciaUnidadService::TIPO_RECEPCION,
        'actuado_id' => null,
        'motivo' => 'Recepción de prueba desde la unidad externa (RF-05).',
        'fecha' => now(),
        'estado_previo_id' => null,
    ]);

    $expediente->update(['estado_actual_id' => $s['evaluacion']->id]);
}

it('responde 403 en la bandeja de la unidad a los usuarios de Control y Fiscalización', function () {
    $s = ubeSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);
    $this->getJson('/api/unidad/bandeja')->assertForbidden();

    $this->actingAs($s['encargada'])->get('/unidad/bandeja')->assertForbidden();
});

it('lista en la bandeja solo las causas cuya última transferencia es una remisión hacia mi unidad', function () {
    $s = ubeSemilla();

    $paraTransparencia = ubeExpediente($s, 'TR');
    ubeRemitirA($paraTransparencia, $s, $s['unidadTransparencia']);

    $paraRepresentacion = ubeExpediente($s, 'RD');
    ubeRemitirA($paraRepresentacion, $s, $s['unidadRepresentacion']);

    // Remitida a Transparencia, devuelta y luego remitida a Representación:
    // Transparencia ya no la tiene en su bandeja (la última manda).
    $remitidaYDevuelta = ubeExpediente($s, 'XX');
    ubeRemitirA($remitidaYDevuelta, $s, $s['unidadTransparencia']);
    ubeRegistrarRecepcion($remitidaYDevuelta, $s, $s['unidadTransparencia']);
    ubeRemitirA($remitidaYDevuelta, $s, $s['unidadRepresentacion']);

    Sanctum::actingAs($s['funcionario'], ['*']);
    $bandeja = $this->getJson('/api/unidad/bandeja')->assertOk();
    $ids = collect($bandeja->json('data'))->pluck('id');

    expect($ids)->toContain($paraTransparencia->id)
        ->not->toContain($paraRepresentacion->id)
        ->not->toContain($remitidaYDevuelta->id);

    Sanctum::actingAs($s['ventanillaRd'], ['*']);
    $bandejaRd = $this->getJson('/api/unidad/bandeja')->assertOk();
    $idsRd = collect($bandejaRd->json('data'))->pluck('id');

    expect($idsRd)->toContain($paraRepresentacion->id)
        ->toContain($remitidaYDevuelta->id)
        ->not->toContain($paraTransparencia->id);
});

it('el detalle de solo lectura expone lo recibido sin actuados ni plazos y solo para la unidad receptora', function () {
    $s = ubeSemilla();

    $paraTransparencia = ubeExpediente($s, 'DT');
    ubeRemitirA($paraTransparencia, $s, $s['unidadTransparencia']);

    $paraRepresentacion = ubeExpediente($s, 'DR');
    ubeRemitirA($paraRepresentacion, $s, $s['unidadRepresentacion']);

    Sanctum::actingAs($s['funcionario'], ['*']);
    $this->getJson("/api/unidad/bandeja/{$paraTransparencia->id}")
        ->assertOk()
        ->assertJsonPath('data.nurej_code', $paraTransparencia->nurej_code)
        ->assertJsonPath('data.estado_actual.codigo', TransferenciaUnidadService::ESTADO_REMITIDO_UNIDAD_EXTERNA)
        ->assertJsonMissingPath('data.actuados')
        ->assertJsonMissingPath('data.plazos')
        ->assertJsonMissingPath('data.pasos');

    $transferencias = $this->getJson("/api/unidad/bandeja/{$paraTransparencia->id}")->json('data.transferencias');
    expect($transferencias)->toHaveCount(1)
        ->and($transferencias[0]['tipo'])->toBe(TransferenciaUnidadService::TIPO_REMISION);

    // Causa de otra unidad: 403 aunque esté remitida.
    $this->getJson("/api/unidad/bandeja/{$paraRepresentacion->id}")->assertForbidden();

    // Usuario de Control y Fiscalización: 403 (no es unidad externa).
    Sanctum::actingAs($s['tecnico'], ['*']);
    $this->getJson("/api/unidad/bandeja/{$paraTransparencia->id}")->assertForbidden();
});

it('rechaza con 422 la remisión hacia Control y Fiscalización', function () {
    $s = ubeSemilla();
    $expediente = ubeExpediente($s, 'CT');

    Sanctum::actingAs($s['encargada'], ['*']);
    $this->postJson("/api/expedientes/{$expediente->id}/remitir-unidad", [
        'unidad_id' => $s['unidadControl']->id,
        'motivo' => 'Intento de remisión hacia la propia unidad de origen, no admitida (RF-05).',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('unidad_id');

    expect($expediente->refresh()->estado_actual_id)->toBe($s['evaluacion']->id);
});

it('excluye Control y Fiscalización del catálogo de unidades con ?externas=1', function () {
    $s = ubeSemilla();

    Sanctum::actingAs($s['encargada'], ['*']);

    $idsExternas = collect($this->getJson('/api/unidades?externas=1')->assertOk()->json('data'))->pluck('codigo');
    expect($idsExternas)->not->toContain(Unidad::CODIGO_CONTROL)
        ->toContain('TRANSPARENCIA')
        ->toContain('REPRESENTACION_DISTRITAL');

    $idsTodas = collect($this->getJson('/api/unidades')->assertOk()->json('data'))->pluck('codigo');
    expect($idsTodas)->toContain(Unidad::CODIGO_CONTROL);
});

it('bloquea con 403 los reportes institucionales a los usuarios de unidades externas', function () {
    $s = ubeSemilla();

    Sanctum::actingAs($s['funcionario'], ['*']);
    $this->getJson('/api/reportes/inexistente/datos')->assertForbidden();

    $this->actingAs($s['ventanillaRd'])->get('/reportes')->assertForbidden();

    // El usuario de Control y Fiscalización no recibe 403 por unidad.
    Sanctum::actingAs($s['tecnico'], ['*']);
    expect($this->getJson('/api/reportes/inexistente/datos')->status())->not->toBe(403);
});

it('sirve las vistas de bandeja y detalle de la unidad a los externos y 403 a Control', function () {
    $s = ubeSemilla();
    $expediente = ubeExpediente($s, 'VW');
    ubeRemitirA($expediente, $s, $s['unidadTransparencia']);

    $this->actingAs($s['funcionario'])
        ->get('/unidad/bandeja')
        ->assertOk()
        ->assertSee('Bandeja de la unidad');

    $this->actingAs($s['funcionario'])
        ->get("/unidad/bandeja/{$expediente->id}")
        ->assertOk()
        ->assertSee('Solo consulta');

    $this->actingAs($s['tecnico'])->get('/unidad/bandeja')->assertForbidden();
    $this->actingAs($s['tecnico'])->get("/unidad/bandeja/{$expediente->id}")->assertForbidden();
});

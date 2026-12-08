<?php

use App\Models\Actuado;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Plazo;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\CaratulaRecepcionService;
use App\Services\RecepcionBandejaService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;

/**
 * @return array{expediente: Expediente, tecnico: Usuario, encargada: Usuario, estado: CatalogoEstado, catalogoRecepcion: CatalogoActuado}
 */
function recepcionBandejaSemilla(): array
{
    $rolTecnico = Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO]);
    $tecnico = Usuario::factory()->create([
        'rol_id' => $rolTecnico->id,
        'activo' => true,
        'password_hash' => Hash::make('password'),
    ]);

    $rolEncargada = Rol::factory()->create(['codigo' => Rol::CODIGO_ENCARGADA]);
    $encargada = Usuario::factory()->create([
        'rol_id' => $rolEncargada->id,
        'activo' => true,
        'password_hash' => Hash::make('password'),
    ]);

    $reglamento = Reglamento::factory()->create(['codigo' => Reglamento::CODIGO_AC_022]);
    $estado = CatalogoEstado::factory()->create(['codigo' => 'EN_EVALUACION']);

    $catalogoOrigen = CatalogoActuado::create([
        'codigo' => 'ACT_SORTEO_INICIAL',
        'nombre' => 'Sorteo Inicial',
        'fase' => 'ADMISIBILIDAD',
        'rol_id' => $rolEncargada->id,
        'estado_destino_id' => $estado->id,
        'es_automatico' => false,
        'requiere_adjunto' => false,
    ]);

    $catalogoRecepcion = CatalogoActuado::create([
        'codigo' => RecepcionBandejaService::CODIGO_ACT_RECEPCION,
        'nombre' => 'Recepción en Bandeja',
        'fase' => 'ADMISIBILIDAD',
        'rol_id' => $rolTecnico->id,
        'estado_origen_id' => null,
        'estado_destino_id' => null,
        'es_automatico' => true,
        'requiere_adjunto' => false,
    ]);

    $expediente = Expediente::create([
        'nurej_code' => 'RECEP-'.fake()->unique()->numberBetween(10000, 99999),
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $reglamento->id,
        'estado_actual_id' => $estado->id,
        'fecha_ingreso' => now(),
        'creado_por' => $tecnico->id,
    ]);

    $actuadoOrigen = Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => $catalogoOrigen->id,
        'usuario_id' => $encargada->id,
        'estado_nuevo_id' => $estado->id,
        'contenido' => ['descripcion' => 'Sorteo de prueba'],
    ])->refresh();

    Asignacion::create([
        'expediente_id' => $expediente->id,
        'usuario_id' => $tecnico->id,
        'rol_id' => $rolTecnico->id,
        'actuado_origen_id' => $actuadoOrigen->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);

    return compact('expediente', 'tecnico', 'encargada', 'estado', 'catalogoRecepcion');
}

function recepcionBandejaConteoRecepcion(Expediente $expediente): int
{
    return Actuado::where('expediente_id', $expediente->id)
        ->whereHas('tipoActuado', fn ($q) => $q->where('codigo', RecepcionBandejaService::CODIGO_ACT_RECEPCION))
        ->count();
}

it('registra ACT_RECEPCION_BANDEJA en la primera apertura del funcionario asignado', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->getJson('/api/expedientes/'.$s['expediente']->id)
        ->assertOk()
        ->assertJsonPath('data.recepcionado', true);

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(1)
        ->and($s['expediente']->fresh()->estado_actual_id)->toBe($s['estado']->id);
});

it('adjunta la carátula de recepción como documento del actuado de recepción', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();

    $recepcion = Actuado::where('expediente_id', $s['expediente']->id)
        ->whereHas('tipoActuado', fn ($q) => $q->where('codigo', RecepcionBandejaService::CODIGO_ACT_RECEPCION))
        ->with('adjuntos')
        ->first();

    expect($recepcion)->not->toBeNull()
        ->and($recepcion->adjuntos)->toHaveCount(1);

    $adjunto = $recepcion->adjuntos->first();

    expect($adjunto->mime_type)->toBe('application/pdf')
        ->and($adjunto->nombre_original)->toStartWith('caratula-recepcion-')
        ->and(Storage::disk('local')->exists($adjunto->ruta_almacenamiento))->toBeTrue();
});

it('no adjunta una segunda carátula en aperturas posteriores', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();
    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();

    $recepcion = Actuado::where('expediente_id', $s['expediente']->id)
        ->whereHas('tipoActuado', fn ($q) => $q->where('codigo', RecepcionBandejaService::CODIGO_ACT_RECEPCION))
        ->with('adjuntos')
        ->first();

    expect($recepcion->adjuntos)->toHaveCount(1);
});

it('no marca recepcionado si falla la carátula y reintenta en la próxima apertura', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $real = app(CaratulaRecepcionService::class);
    $intentos = 0;

    $this->mock(CaratulaRecepcionService::class, function ($mock) use ($real, &$intentos) {
        $mock->shouldReceive('generar')->andReturnUsing(function (...$args) use ($real, &$intentos) {
            $intentos++;

            if ($intentos === 1) {
                throw new RuntimeException('Fallo simulado al generar la carátula.');
            }

            return $real->generar(...$args);
        });
    });

    $this->getJson('/api/expedientes/'.$s['expediente']->id)
        ->assertOk()
        ->assertJsonPath('data.recepcionado', false)
        ->assertJsonPath('meta.recepcion_registrada', false);

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(0);

    $this->getJson('/api/expedientes/'.$s['expediente']->id)
        ->assertOk()
        ->assertJsonPath('data.recepcionado', true)
        ->assertJsonPath('meta.recepcion_registrada', true);

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(1);
});

it('no duplica la recepcion en aperturas posteriores', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();
    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();
    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(1);
});

it('deja al nuevo funcionario como NO recepcionado tras la reasignacion', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);
    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(1);

    $rolNuevo = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_JURIDICO]);
    $nuevo = Usuario::factory()->create(['rol_id' => $rolNuevo->id, 'activo' => true]);

    $catalogoReasignacion = CatalogoActuado::create([
        'codigo' => 'ACT_REASIGNACION_TEST',
        'nombre' => 'Reasignación',
        'fase' => 'TEST',
        'rol_id' => $s['encargada']->rol_id,
        'estado_destino_id' => $s['estado']->id,
        'es_automatico' => false,
        'requiere_adjunto' => false,
    ]);

    $actuadoReasignacion = Actuado::create([
        'expediente_id' => $s['expediente']->id,
        'catalogo_actuado_id' => $catalogoReasignacion->id,
        'usuario_id' => $s['encargada']->id,
        'estado_nuevo_id' => $s['estado']->id,
        'contenido' => ['descripcion' => 'Reasignación de prueba'],
    ])->refresh();

    Asignacion::where('expediente_id', $s['expediente']->id)->update(['activa' => false]);
    Asignacion::create([
        'expediente_id' => $s['expediente']->id,
        'usuario_id' => $nuevo->id,
        'rol_id' => $rolNuevo->id,
        'actuado_origen_id' => $actuadoReasignacion->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);

    $expediente = $s['expediente']->fresh(['asignacionActiva', 'actuados.tipoActuado']);

    expect(app(RecepcionBandejaService::class)->fueRecibido($expediente))->toBeFalse();

    Sanctum::actingAs($nuevo, ['*']);
    $this->getJson('/api/expedientes/'.$s['expediente']->id)
        ->assertOk()
        ->assertJsonPath('data.recepcionado', true);

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(2);
});

it('no genera recepcion cuando el usuario no es el asignado activo', function () {
    $s = recepcionBandejaSemilla();

    $rolOtro = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_FINANCIERO]);
    $otro = Usuario::factory()->create(['rol_id' => $rolOtro->id, 'activo' => true]);

    Sanctum::actingAs($otro, ['*']);
    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertForbidden();

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(0);
});

it('no genera recepcion cuando la Encargada consulta el detalle', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['encargada'], ['*']);
    $this->getJson('/api/expedientes/'.$s['expediente']->id)
        ->assertOk()
        ->assertJsonPath('data.recepcionado', false);

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(0);
});

it('bloquea con 422 la emision generica de ACT_RECEPCION_BANDEJA', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->postJson('/api/expedientes/'.$s['expediente']->id.'/actuados', [
        'catalogo_actuado_id' => $s['catalogoRecepcion']->id,
        'descripcion' => 'Intento manual de recepción en bandeja.',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('catalogo_actuado_id');

    expect(recepcionBandejaConteoRecepcion($s['expediente']))->toBe(0);
});

it('expone recepcionado en la bandeja del operador', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $antes = $this->getJson('/api/bandeja')->assertOk();
    expect($antes->json('data.0.recepcionado'))->toBeFalse();

    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();

    $despues = $this->getJson('/api/bandeja')->assertOk();
    expect($despues->json('data.0.recepcionado'))->toBeTrue();
});

it('exponde en meta si la recepcion se registro en esta apertura', function () {
    $s = recepcionBandejaSemilla();

    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->getJson('/api/expedientes/'.$s['expediente']->id)
        ->assertOk()
        ->assertJsonPath('meta.recepcion_registrada', true);

    $this->getJson('/api/expedientes/'.$s['expediente']->id)
        ->assertOk()
        ->assertJsonPath('meta.recepcion_registrada', false);
});

it('no cambia estado ni plazos al registrar la recepcion', function () {
    $s = recepcionBandejaSemilla();

    $plazosPrevios = Plazo::where('expediente_id', $s['expediente']->id)->count();

    Sanctum::actingAs($s['tecnico'], ['*']);
    $this->getJson('/api/expedientes/'.$s['expediente']->id)->assertOk();

    $expediente = $s['expediente']->fresh();

    expect($expediente->estado_actual_id)->toBe($s['estado']->id)
        ->and(Plazo::where('expediente_id', $s['expediente']->id)->count())->toBe($plazosPrevios);
});

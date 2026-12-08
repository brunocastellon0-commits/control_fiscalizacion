<?php

use App\Models\Actuado;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\CatalogoRequisito;
use App\Models\EvaluacionAdmisibilidad;
use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\CatalogoActuadoSeeder;
use Database\Seeders\CatalogoEstadoSeeder;
use Database\Seeders\CatalogoRequisitoSeeder;
use Database\Seeders\ReglamentoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Fase B — Enmienda de un actuado: corrige la descripción de un actuado ya
 * emitido mediante un ACT_ENMIENDA append-only que lo referencia
 * (actuado_referencia_id). El original es inmutable y el estado procesal
 * de la causa no cambia.
 *
 * @return array{
 *     expediente: Expediente,
 *     tecnico: Usuario,
 *     tecnicoAjeno: Usuario,
 *     estado: CatalogoEstado,
 *     actuadoBase: Actuado,
 * }
 */
function actuadoEnmiendaSemilla(TestCase $test): array
{
    Storage::fake('local');

    foreach ([
        RolSeeder::class,
        CatalogoEstadoSeeder::class,
        ReglamentoSeeder::class,
        CatalogoActuadoSeeder::class,
    ] as $seeder) {
        $test->seed($seeder);
    }

    $rolTecnico = Rol::where('codigo', Rol::CODIGO_TECNICO)->firstOrFail();
    $estado = CatalogoEstado::where('codigo', 'EN_EVALUACION')->firstOrFail();
    $ac022 = Reglamento::where('codigo', 'AC_022_2018')->firstOrFail();

    $tecnico = Usuario::factory()->create(['rol_id' => $rolTecnico->id, 'activo' => true]);
    $tecnicoAjeno = Usuario::factory()->create(['rol_id' => $rolTecnico->id, 'activo' => true]);

    $expediente = Expediente::create([
        'nurej_code' => 'EXP-EA-'.fake()->unique()->numberBetween(100000, 999999),
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $ac022->id,
        'estado_actual_id' => $estado->id,
        'resumen_hechos' => 'Hechos de la causa para enmienda de actuado.',
        'fecha_ingreso' => now(),
        'creado_por' => $tecnico->id,
    ]);

    $actuadoBase = Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => CatalogoActuado::where('codigo', 'ACT_RECEPCION_BANDEJA')->firstOrFail()->id,
        'usuario_id' => $tecnico->id,
        'estado_nuevo_id' => $estado->id,
        'contenido' => ['descripcion' => 'Descripcion original con errata.'],
    ])->refresh();

    Asignacion::create([
        'expediente_id' => $expediente->id,
        'usuario_id' => $tecnico->id,
        'rol_id' => $rolTecnico->id,
        'actuado_origen_id' => $actuadoBase->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);

    return [
        'expediente' => $expediente,
        'tecnico' => $tecnico,
        'tecnicoAjeno' => $tecnicoAjeno,
        'estado' => $estado,
        'actuadoBase' => $actuadoBase,
    ];
}

/**
 * Escenario de enmienda con requisitos: sobre el mismo expediente se crea un
 * ACT_OBSERVACION con su snapshot original de evaluación (críticos cumplidos,
 * no crítico faltante) y el catálogo de requisitos activos del reglamento.
 *
 * @return array{
 *     expediente: Expediente,
 *     tecnico: Usuario,
 *     estado: CatalogoEstado,
 *     actuadoBase: Actuado,
 *     actuadoObservacion: Actuado,
 *     requisitos: Collection<int, CatalogoRequisito>,
 *     originales: Collection<int, EvaluacionAdmisibilidad>,
 * }
 */
function enmiendaRequisitosSemilla(TestCase $test): array
{
    $s = actuadoEnmiendaSemilla($test);
    $test->seed(CatalogoRequisitoSeeder::class);

    $actuadoObservacion = Actuado::create([
        'expediente_id' => $s['expediente']->id,
        'catalogo_actuado_id' => CatalogoActuado::where('codigo', 'ACT_OBSERVACION')->firstOrFail()->id,
        'usuario_id' => $s['tecnico']->id,
        'estado_nuevo_id' => $s['estado']->id,
        'contenido' => [
            'descripcion' => 'Observacion original con errata.',
            'detalle_observacion' => 'Detalle original de la observacion.',
        ],
    ])->refresh();

    $requisitos = CatalogoRequisito::where('reglamento_id', $s['expediente']->reglamento_id)
        ->where('activo', true)
        ->orderBy('orden')
        ->get();

    $originales = $requisitos->map(fn (CatalogoRequisito $req) => EvaluacionAdmisibilidad::create([
        'expediente_id' => $s['expediente']->id,
        'requisito_id' => $req->id,
        'cumple' => $req->es_critico,
        'operador_id' => $s['tecnico']->id,
        'actuado_id' => $actuadoObservacion->id,
    ]));

    return array_merge($s, [
        'actuadoObservacion' => $actuadoObservacion,
        'requisitos' => $requisitos,
        'originales' => $originales,
    ]);
}

it('enmienda un actuado: 200, actuado de referencia append-only y estado sin cambio', function () {
    $s = actuadoEnmiendaSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $response = $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoBase']->id}/enmienda",
        [
            'descripcion' => 'Descripcion original corregida.',
            'motivo' => 'Correccion de errata en la transcripcion.',
        ],
    );

    $response->assertStatus(200)
        ->assertJsonStructure(['actuado_enmienda_id', 'expediente_actualizado']);

    $enmienda = Actuado::findOrFail($response->json('actuado_enmienda_id'));

    expect($enmienda->tipoActuado->codigo)->toBe('ACT_ENMIENDA')
        ->and($enmienda->actuado_referencia_id)->toBe($s['actuadoBase']->id)
        ->and($enmienda->contenido['descripcion'])->toBe('Descripcion original corregida.')
        ->and($enmienda->contenido['motivo'])->toBe('Correccion de errata en la transcripcion.')
        ->and($enmienda->hash_actuado)->toMatch('/^[0-9a-f]{64}$/')
        ->and($enmienda->hash_anterior)->toBe($s['actuadoBase']->hash_actuado);

    // No-op de estado: no transiciona la causa ni toca los relojes.
    expect($enmienda->estado_anterior_id)->toBe($s['estado']->id)
        ->and($enmienda->estado_nuevo_id)->toBe($s['estado']->id)
        ->and($s['expediente']->fresh()->estado_actual_id)->toBe($s['estado']->id);

    // El actuado original permanece inmutable.
    $original = $s['actuadoBase']->fresh();
    expect($original->contenido['descripcion'])->toBe('Descripcion original con errata.')
        ->and($original->actuado_referencia_id)->toBeNull();
});

it('responde 404 al enmiendar un actuado de otro expediente', function () {
    $s = actuadoEnmiendaSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $ac022 = Reglamento::where('codigo', 'AC_022_2018')->firstOrFail();
    $otroExpediente = Expediente::create([
        'nurej_code' => 'EXP-EA2-'.fake()->unique()->numberBetween(100000, 999999),
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $ac022->id,
        'estado_actual_id' => $s['estado']->id,
        'fecha_ingreso' => now(),
        'creado_por' => $s['tecnico']->id,
    ]);
    $actuadoAjeno = Actuado::create([
        'expediente_id' => $otroExpediente->id,
        'catalogo_actuado_id' => CatalogoActuado::where('codigo', 'ACT_RECEPCION_BANDEJA')->firstOrFail()->id,
        'usuario_id' => $s['tecnico']->id,
        'estado_nuevo_id' => $s['estado']->id,
        'contenido' => ['descripcion' => 'Actuado de otro expediente.'],
    ]);

    $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$actuadoAjeno->id}/enmienda",
        ['descripcion' => 'Descripcion valida.', 'motivo' => 'Motivo valido para el 404.'],
    )->assertStatus(404);
});

it('rechaza con 422 una segunda enmienda sobre el mismo actuado', function () {
    $s = actuadoEnmiendaSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $ruta = "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoBase']->id}/enmienda";
    $datos = ['descripcion' => 'Primera descripcion corregida.', 'motivo' => 'Motivo de la primera enmienda.'];

    $this->postConAdjunto($ruta, $datos)->assertStatus(200);

    $this->postConAdjunto($ruta, [
        'descripcion' => 'Segunda descripcion corregida.',
        'motivo' => 'Motivo de la segunda enmienda.',
    ])->assertStatus(422)->assertJsonValidationErrors(['actuado']);
});

it('rechaza con 422 enmiendar un actuado que ya es una enmienda', function () {
    $s = actuadoEnmiendaSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $primera = $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoBase']->id}/enmienda",
        ['descripcion' => 'Descripcion corregida unica.', 'motivo' => 'Motivo valido de la enmienda.'],
    )->assertStatus(200);

    $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$primera->json('actuado_enmienda_id')}/enmienda",
        ['descripcion' => 'Descripcion de la enmienda.', 'motivo' => 'Motivo sobre una enmienda.'],
    )->assertStatus(422)->assertJsonValidationErrors(['actuado']);
});

it('exige el adjunto PDF al enmendar un actuado', function () {
    $s = actuadoEnmiendaSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->postJson(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoBase']->id}/enmienda",
        ['descripcion' => 'Descripcion corregida.', 'motivo' => 'Motivo de la enmienda.'],
    )->assertStatus(422)->assertJsonValidationErrors(['adjunto']);
});

it('prohíbe la enmienda al operador sin asignación activa del expediente', function () {
    $s = actuadoEnmiendaSemilla($this);
    Sanctum::actingAs($s['tecnicoAjeno'], ['*']);

    $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoBase']->id}/enmienda",
        ['descripcion' => 'Descripcion corregida.', 'motivo' => 'Motivo sin autorizacion.'],
    )->assertStatus(403);
});

it('rechaza con 422 enmendar un actuado de sorteo', function () {
    $s = actuadoEnmiendaSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $sorteo = Actuado::create([
        'expediente_id' => $s['expediente']->id,
        'catalogo_actuado_id' => CatalogoActuado::where('codigo', 'ACT_SORTEO_INICIAL')->firstOrFail()->id,
        'usuario_id' => $s['tecnico']->id,
        'estado_nuevo_id' => $s['estado']->id,
        'contenido' => ['descripcion' => 'Sorteo inicial de la causa.'],
    ])->refresh();

    $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$sorteo->id}/enmienda",
        ['descripcion' => 'Sorteo corregido.', 'motivo' => 'Intento de enmienda sobre sorteo.'],
    )->assertStatus(422)->assertJsonValidationErrors(['actuado']);

    expect(Actuado::where('actuado_referencia_id', $sorteo->id)->count())->toBe(0);
});

it('rechaza con 422 enmendar un actuado ajeno (no autor)', function () {
    $s = actuadoEnmiendaSemilla($this);

    // El tecnicoAjeno toma la bandeja (supera la policy de asignación) pero
    // el actuado base fue emitido por $tecnico: no es su autor.
    Asignacion::where('expediente_id', $s['expediente']->id)->update(['activa' => false]);
    Asignacion::create([
        'expediente_id' => $s['expediente']->id,
        'usuario_id' => $s['tecnicoAjeno']->id,
        'rol_id' => $s['tecnicoAjeno']->rol_id,
        'actuado_origen_id' => $s['actuadoBase']->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);

    Sanctum::actingAs($s['tecnicoAjeno'], ['*']);

    $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoBase']->id}/enmienda",
        ['descripcion' => 'Descripcion corregida.', 'motivo' => 'Motivo sin ser el autor.'],
    )->assertStatus(422)->assertJsonValidationErrors(['actuado']);

    expect(Actuado::where('actuado_referencia_id', $s['actuadoBase']->id)->count())->toBe(0);
});

it('enmienda con requisitos: rechaza el checklist y no crea una nueva evaluación', function () {
    $s = enmiendaRequisitosSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $originalesAntes = EvaluacionAdmisibilidad::whereIn('id', $s['originales']->pluck('id'))
        ->orderBy('id')
        ->get()
        ->map(fn (EvaluacionAdmisibilidad $e) => [
            'id' => $e->id,
            'cumple' => $e->cumple,
            'actuado_id' => $e->actuado_id,
            'operador_id' => $e->operador_id,
        ])->all();

    $snapshotEnviado = $s['requisitos']
        ->map(fn (CatalogoRequisito $req) => ['requisito_id' => $req->id, 'cumple' => true])
        ->values()
        ->all();

    $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoObservacion']->id}/enmienda",
        [
            'descripcion' => 'Observacion corregida tras verificar los requisitos.',
            'motivo' => 'Se corrige la descripcion tras la revision del checklist.',
            'requisitos' => $snapshotEnviado,
        ],
    )->assertStatus(422)->assertJsonValidationErrors(['requisitos']);

    // Sin enmienda, sin snapshot nuevo: la evaluación original queda intacta.
    expect(Actuado::where('actuado_referencia_id', $s['actuadoObservacion']->id)->count())->toBe(0)
        ->and(EvaluacionAdmisibilidad::where('expediente_id', $s['expediente']->id)->count())
        ->toBe($s['originales']->count());

    $originalesDespues = EvaluacionAdmisibilidad::whereIn('id', $s['originales']->pluck('id'))
        ->orderBy('id')
        ->get()
        ->map(fn (EvaluacionAdmisibilidad $e) => [
            'id' => $e->id,
            'cumple' => $e->cumple,
            'actuado_id' => $e->actuado_id,
            'operador_id' => $e->operador_id,
        ])->all();

    expect($originalesDespues)->toBe($originalesAntes);

    // GET /requisitos sigue mostrando el snapshot original (sin latest-wins de enmienda).
    $respuesta = $this->getJson("/api/expedientes/{$s['expediente']->id}/requisitos")->assertOk();
    $lista = $respuesta->json('data') ?? $respuesta->json();

    expect($lista)->toHaveCount($s['requisitos']->count())
        ->and(collect($lista)->every(fn ($req) => ($req['cumple'] ?? null) === ($s['originales']->firstWhere('requisito_id', $req['id'])?->cumple)))->toBeTrue();
});

it('rechaza con 422 cualquier envío de requisitos en la enmienda', function () {
    $s = enmiendaRequisitosSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $ruta = "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoObservacion']->id}/enmienda";
    $base = [
        'descripcion' => 'Observacion corregida con validez.',
        'motivo' => 'Motivo valido para la enmienda.',
    ];

    // Checklist incompleto.
    $this->postConAdjunto($ruta, [
        ...$base,
        'requisitos' => [
            ['requisito_id' => $s['requisitos']->first()->id, 'cumple' => true],
        ],
    ])->assertStatus(422)->assertJsonValidationErrors(['requisitos']);

    // Checklist completo (antes admitido como snapshot).
    $this->postConAdjunto($ruta, [
        ...$base,
        'requisitos' => $s['requisitos']
            ->map(fn (CatalogoRequisito $req) => ['requisito_id' => $req->id, 'cumple' => true])
            ->values()
            ->all(),
    ])->assertStatus(422)->assertJsonValidationErrors(['requisitos']);

    // Ninguna enmienda se registra en los intentos fallidos.
    expect(Actuado::where('actuado_referencia_id', $s['actuadoObservacion']->id)->count())->toBe(0);
});

it('rechaza con 422 registrar requisitos al enmendar un actuado que no es observación o rechazo', function () {
    $s = enmiendaRequisitosSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoBase']->id}/enmienda",
        [
            'descripcion' => 'Descripcion corregida con validez.',
            'motivo' => 'Motivo valido para la enmienda.',
            'requisitos' => $s['requisitos']
                ->map(fn (CatalogoRequisito $req) => ['requisito_id' => $req->id, 'cumple' => true])
                ->values()
                ->all(),
        ],
    )->assertStatus(422)->assertJsonValidationErrors(['requisitos']);

    expect(Actuado::where('actuado_referencia_id', $s['actuadoBase']->id)->count())->toBe(0);
});

it('bloquea la segunda enmienda sin insertar un snapshot adicional', function () {
    $s = enmiendaRequisitosSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $ruta = "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoObservacion']->id}/enmienda";

    $primera = $this->postConAdjunto($ruta, [
        'descripcion' => 'Observacion corregida en la primera enmienda.',
        'motivo' => 'Motivo valido de la primera enmienda.',
    ])->assertStatus(200);

    $enmienda1 = Actuado::findOrFail($primera->json('actuado_enmienda_id'));
    $filasEnmienda1 = EvaluacionAdmisibilidad::where('actuado_id', $enmienda1->id)->count();

    $this->postConAdjunto($ruta, [
        'descripcion' => 'Observacion corregida en la segunda enmienda.',
        'motivo' => 'Motivo valido de la segunda enmienda.',
    ])->assertStatus(422)->assertJsonValidationErrors(['actuado']);

    expect(Actuado::where('actuado_referencia_id', $s['actuadoObservacion']->id)->count())->toBe(1)
        ->and($filasEnmienda1)->toBe(0)
        ->and(EvaluacionAdmisibilidad::where('actuado_id', $enmienda1->id)->count())->toBe(0);
});

it('enmienda sin requisitos solo corrige el texto y no toca la evaluación original', function () {
    $s = enmiendaRequisitosSemilla($this);
    Sanctum::actingAs($s['tecnico'], ['*']);

    $originalesAntes = EvaluacionAdmisibilidad::whereIn('id', $s['originales']->pluck('id'))
        ->orderBy('id')
        ->get()
        ->map(fn (EvaluacionAdmisibilidad $e) => [
            'id' => $e->id,
            'cumple' => $e->cumple,
            'actuado_id' => $e->actuado_id,
        ])->all();

    $response = $this->postConAdjunto(
        "/api/expedientes/{$s['expediente']->id}/actuados/{$s['actuadoObservacion']->id}/enmienda",
        [
            'descripcion' => 'Observacion corregida solo en texto.',
            'motivo' => 'Correccion de redaccion sin reabrir evaluacion.',
        ],
    )->assertStatus(200);

    $enmienda = Actuado::findOrFail($response->json('actuado_enmienda_id'));

    expect($enmienda->tipoActuado->codigo)->toBe('ACT_ENMIENDA')
        ->and(EvaluacionAdmisibilidad::where('actuado_id', $enmienda->id)->count())->toBe(0)
        ->and(EvaluacionAdmisibilidad::whereIn('id', $s['originales']->pluck('id'))->orderBy('id')->get()
            ->map(fn (EvaluacionAdmisibilidad $e) => [
                'id' => $e->id,
                'cumple' => $e->cumple,
                'actuado_id' => $e->actuado_id,
            ])->all())
        ->toBe($originalesAntes);

    // La enmienda no se convierte en cadena de evaluaciones.
    expect(EvaluacionAdmisibilidad::where('expediente_id', $s['expediente']->id)->count())
        ->toBe($s['originales']->count());
});

<?php

use App\Models\Actuado;
use App\Models\Asignacion;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\ParametroPlazo;
use App\Models\Plazo;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ActuadoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function relojProcesualSemilla(): array
{
    $rolTecnico = Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO]);
    $tecnico = Usuario::factory()->create(['rol_id' => $rolTecnico->id]);

    $rolEncargada = Rol::factory()->create(['codigo' => Rol::CODIGO_ENCARGADA]);
    $encargada = Usuario::factory()->create(['rol_id' => $rolEncargada->id]);

    $rolAuditor = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_JURIDICO]);
    $auditor = Usuario::factory()->create(['rol_id' => $rolAuditor->id]);

    $reglamento = Reglamento::factory()->create(['codigo' => 'AC_022_2018']);

    $evaluacion = CatalogoEstado::factory()->create(['codigo' => 'EN_EVALUACION']);
    $admitido = CatalogoEstado::factory()->create(['codigo' => 'ADMITIDO']);
    $planificacion = CatalogoEstado::factory()->create(['codigo' => 'EN_PLANIFICACION']);
    $investigacion = CatalogoEstado::factory()->create(['codigo' => 'EN_INVESTIGACION']);

    $catalogoAdmision = CatalogoActuado::create([
        'codigo' => 'ACT_ADMISION',
        'nombre' => 'Admision',
        'fase' => 'ADMISIBILIDAD',
        'rol_id' => $rolAuditor->id,
        'estado_origen_id' => $evaluacion->id,
        'estado_destino_id' => $admitido->id,
        'es_automatico' => false,
        'requiere_adjunto' => false,
    ]);

    $catalogoVistoBueno = CatalogoActuado::create([
        'codigo' => 'ACT_VISTO_BUENO_PLANIFICACION',
        'nombre' => 'Visto Bueno a Planificacion',
        'fase' => 'PLANIFICACION',
        'rol_id' => $rolEncargada->id,
        'estado_origen_id' => null,
        'estado_destino_id' => null,
        'es_automatico' => false,
        'requiere_adjunto' => false,
    ]);

    // D-6b: al aterrizar en ADMITIDO el expediente continúa automáticamente
    // a EN_PLANIFICACION con este actuado del sistema.
    $catalogoPaso = CatalogoActuado::create([
        'codigo' => ActuadoService::CODIGO_PASO_PLANIFICACION,
        'nombre' => 'Paso Automatico a Planificacion',
        'fase' => 'ADMISIBILIDAD',
        'rol_id' => $rolEncargada->id,
        'estado_origen_id' => $admitido->id,
        'estado_destino_id' => $planificacion->id,
        'es_automatico' => true,
        'requiere_adjunto' => false,
    ]);

    ParametroPlazo::create([
        'reglamento_id' => $reglamento->id,
        'tipo_plazo' => 'PLANIFICACION',
        'subtipo' => null,
        'dias_habiles' => 2,
        'base_legal' => 'AC_022_2018',
        'activo' => true,
    ]);

    ParametroPlazo::create([
        'reglamento_id' => $reglamento->id,
        'tipo_plazo' => 'EJECUCION',
        'subtipo' => 'JURISDICCIONAL',
        'dias_habiles' => 10,
        'base_legal' => 'AC_022_2018',
        'activo' => true,
    ]);

    return compact(
        'tecnico', 'encargada', 'auditor',
        'reglamento',
        'evaluacion', 'admitido', 'planificacion', 'investigacion',
        'catalogoAdmision', 'catalogoVistoBueno', 'catalogoPaso',
    );
}

function relojProcesualCrearExpediente(int $estadoId, int $creadorId, int $reglamentoId): Expediente
{
    return Expediente::create([
        'nured_code' => 'EXP-'.fake()->unique()->numberBetween(10000, 99999),
        'via' => 'INGRESO_VERBAL',
        'naturaleza' => Expediente::NATURALEZA_JURISDICCIONAL,
        'reglamento_id' => $reglamentoId,
        'estado_actual_id' => $estadoId,
        'fecha_ingreso' => now(),
        'creado_por' => $creadorId,
    ]);
}

function relojProcesualAsignarActivamente(Expediente $expediente, Usuario $usuario, int $estadoId, int $catalogoId): void
{
    $actuado = Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => $catalogoId,
        'usuario_id' => $usuario->id,
        'estado_nuevo_id' => $estadoId,
        'contenido' => ['tipo' => 'ASIGNACION'],
    ])->refresh();

    Asignacion::create([
        'expediente_id' => $expediente->id,
        'usuario_id' => $usuario->id,
        'rol_id' => $usuario->rol_id,
        'actuado_origen_id' => $actuado->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);
}

it('la admision abre el plazo de PLANIFICACION, no el de EJECUCION', function () {
    [
        'auditor' => $auditor,
        'reglamento' => $reglamento,
        'evaluacion' => $evaluacion,
        'admitido' => $admitido,
        'planificacion' => $planificacion,
        'catalogoAdmision' => $catalogoAdmision,
    ] = relojProcesualSemilla();

    $expediente = relojProcesualCrearExpediente($evaluacion->id, $auditor->id, $reglamento->id);
    relojProcesualAsignarActivamente($expediente, $auditor, $evaluacion->id, $catalogoAdmision->id);

    // El endpoint genérico bloquea ACT_ADMISION (flujo especializado);
    // se emite vía servicio para abrir el plazo de PLANIFICACION.
    app(ActuadoService::class)->registerActuado(
        expediente: $expediente,
        catalogoActuado: $catalogoAdmision,
        emisor: $auditor,
        descripcion: 'Admision del expediente tras revisar requisitos.',
        metadatos: ['tipo' => 'EVALUACION_ADMISIBILIDAD'],
    );

    // D-6b: ADMITIDO es transitorio; el paso automático deja el expediente
    // en EN_PLANIFICACION con el actuado del sistema encadenado.
    $expediente->refresh();
    expect($expediente->estado_actual_id)->toBe($planificacion->id)
        ->and($expediente->actuados()->whereHas('tipoActuado', fn ($q) => $q->where('codigo', 'ACT_PASO_PLANIFICACION'))->count())->toBe(1);

    $plazoPlanificacion = Plazo::where('expediente_id', $expediente->id)
        ->where('tipo_plazo', 'PLANIFICACION')
        ->first();

    expect($plazoPlanificacion)->not->toBeNull()
        ->and($plazoPlanificacion->dias_habiles_otorgados)->toBe(2)
        ->and($plazoPlanificacion->estado)->toBe('VIGENTE');

    expect(Plazo::where('expediente_id', $expediente->id)
        ->where('tipo_plazo', 'EJECUCION')->exists())->toBeFalse();
});

it('el Visto Bueno a Planificacion no arranca por si solo el reloj EJECUCION', function () {
    [
        'encargada' => $encargada,
        'reglamento' => $reglamento,
        'planificacion' => $planificacion,
        'catalogoVistoBueno' => $catalogoVistoBueno,
    ] = relojProcesualSemilla();

    $catalogoMpa = CatalogoActuado::create([
        'codigo' => 'ACT_MPA',
        'nombre' => 'Memorando de Planificacion de Auditoria',
        'fase' => 'PLANIFICACION',
        'rol_id' => $encargada->rol_id,
        'estado_origen_id' => $planificacion->id,
        'estado_destino_id' => $planificacion->id,
        'es_automatico' => false,
        'requiere_adjunto' => true,
    ]);

    $expediente = relojProcesualCrearExpediente($planificacion->id, $encargada->id, $reglamento->id);

    Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => $catalogoMpa->id,
        'usuario_id' => $encargada->id,
        'estado_anterior_id' => $planificacion->id,
        'estado_nuevo_id' => $planificacion->id,
        'contenido' => ['tipo' => 'MPA'],
    ])->refresh();

    Sanctum::actingAs($encargada, ['*']);

    $this->postJson('/api/expedientes/'.$expediente->id.'/planificacion/visto-bueno')
        ->assertStatus(201)
        ->assertJsonPath('data.estado_nuevo.codigo', 'EN_PLANIFICACION')
        ->assertJsonPath('data.tipo_actuado.codigo', 'ACT_VISTO_BUENO_PLANIFICACION');

    expect(Plazo::where('expediente_id', $expediente->id)
        ->where('tipo_plazo', 'EJECUCION')->exists())->toBeFalse();
});

it('bloquea a un rol distinto de Encargada emitir el Visto Bueno', function () {
    [
        'tecnico' => $tecnico,
        'reglamento' => $reglamento,
        'admitido' => $admitido,
        'catalogoVistoBueno' => $catalogoVistoBueno,
    ] = relojProcesualSemilla();

    $expediente = relojProcesualCrearExpediente($admitido->id, $tecnico->id, $reglamento->id);
    relojProcesualAsignarActivamente($expediente, $tecnico, $admitido->id, $catalogoVistoBueno->id);

    Sanctum::actingAs($tecnico, ['*']);

    Storage::fake('local');

    $this->post('/api/expedientes/'.$expediente->id.'/actuados', [
        'catalogo_actuado_id' => $catalogoVistoBueno->id,
        'adjunto' => UploadedFile::fake()->create('respaldo.pdf', 100, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertForbidden();
});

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
use App\Services\PlazoCalculatorService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function naturalezaSemillaApertura(): array
{
    $rolTecnico = Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO]);

    $rolVentanilla = Rol::factory()->create(['codigo' => Rol::CODIGO_VENTANILLA]);
    $ventanilla = Usuario::factory()->create(['rol_id' => $rolVentanilla->id]);

    $pendiente = CatalogoEstado::factory()->create(['codigo' => 'PENDIENTE_SORTEO']);

    CatalogoActuado::create([
        'codigo' => 'ACT_REGISTRO_DIGITALIZACION',
        'nombre' => 'Registro y Digitalizacion',
        'fase' => 'REGISTRO',
        'rol_id' => $rolTecnico->id,
        'estado_destino_id' => $pendiente->id,
        'es_automatico' => false,
        'requiere_adjunto' => true,
    ]);

    $reglamento = Reglamento::factory()->create(['codigo' => Reglamento::CODIGO_AC_022]);

    return compact('ventanilla', 'pendiente', 'reglamento');
}

function naturalezaPayloadApertura(int $reglamentoId, ?string $naturaleza): array
{
    $payload = [
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => $reglamentoId,
        'resumen_hechos' => 'Hechos denunciados ante la autoridad municipal.',
        'partes' => [
            ['tipo' => 'DENUNCIANTE', 'nombre_completo' => 'Juan Perez', 'documento_identidad' => '1234567'],
            ['tipo' => 'DENUNCIADO', 'nombre_completo' => 'Autoridad Municipal', 'cargo_institucion' => 'Intendente'],
        ],
    ];

    if ($naturaleza !== null) {
        $payload['naturaleza'] = $naturaleza;
    }

    return $payload;
}

function naturalezaSemillaVistoBueno(): array
{
    $rolEncargada = Rol::factory()->create(['codigo' => Rol::CODIGO_ENCARGADA]);
    $encargada = Usuario::factory()->create(['rol_id' => $rolEncargada->id]);

    $reglamento = Reglamento::factory()->create(['codigo' => 'AC_022_2018']);

    $admitido = CatalogoEstado::factory()->create(['codigo' => 'ADMITIDO']);
    $investigacion = CatalogoEstado::factory()->create(['codigo' => 'EN_INVESTIGACION']);
    $enPlanificacion = CatalogoEstado::factory()->create(['codigo' => 'EN_PLANIFICACION']);
    $enEjecucion = CatalogoEstado::factory()->create(['codigo' => 'EN_EJECUCION']);

    CatalogoActuado::create([
        'codigo' => 'ACT_VISTO_BUENO_PLANIFICACION',
        'nombre' => 'Visto Bueno a Planificacion',
        'fase' => 'PLANIFICACION',
        'rol_id' => $rolEncargada->id,
        'estado_origen_id' => $admitido->id,
        'estado_destino_id' => $investigacion->id,
        'es_automatico' => false,
        'requiere_adjunto' => false,
    ]);

    CatalogoActuado::create([
        'codigo' => 'ACT_CRONOGRAMA_TRABAJO',
        'nombre' => 'Cronograma de Trabajo',
        'fase' => 'PLANIFICACION',
        'rol_id' => Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO])->id,
        'estado_origen_id' => $enPlanificacion->id,
        'estado_destino_id' => $enEjecucion->id,
        'es_automatico' => false,
        'requiere_adjunto' => true,
    ]);

    CatalogoActuado::create([
        'codigo' => ActuadoService::CODIGO_PASO_PLANIFICACION,
        'nombre' => 'Paso Automatico a Planificacion',
        'fase' => 'ADMISIBILIDAD',
        'rol_id' => $rolEncargada->id,
        'estado_origen_id' => $admitido->id,
        'estado_destino_id' => $investigacion->id,
        'es_automatico' => true,
        'requiere_adjunto' => false,
    ]);

    ParametroPlazo::create([
        'reglamento_id' => $reglamento->id,
        'tipo_plazo' => 'EJECUCION',
        'subtipo' => 'JURISDICCIONAL',
        'dias_habiles' => 10,
        'base_legal' => 'AC_022_2018',
        'activo' => true,
    ]);

    ParametroPlazo::create([
        'reglamento_id' => $reglamento->id,
        'tipo_plazo' => 'EJECUCION',
        'subtipo' => 'ADMINISTRATIVA',
        'dias_habiles' => 15,
        'base_legal' => 'AC_022_2018',
        'activo' => true,
    ]);

    return compact('encargada', 'reglamento', 'admitido', 'investigacion');
}

function naturalezaCrearExpediente(int $estadoId, int $creadorId, int $reglamentoId, ?string $naturaleza): Expediente
{
    return Expediente::create([
        'nured_code' => 'EXP-'.fake()->unique()->numberBetween(10000, 99999),
        'via' => 'INGRESO_VERBAL',
        'naturaleza' => $naturaleza,
        'reglamento_id' => $reglamentoId,
        'estado_actual_id' => $estadoId,
        'fecha_ingreso' => now(),
        'creado_por' => $creadorId,
    ]);
}

it('rechaza la apertura cuando falta la naturaleza', function () {
    Storage::fake('local');
    $semilla = naturalezaSemillaApertura();

    Sanctum::actingAs($semilla['ventanilla'], ['*']);

    $this->post('/api/expedientes', naturalezaPayloadApertura($semilla['reglamento']->id, null), [
        'Accept' => 'application/json',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('naturaleza');

    expect(Expediente::count())->toBe(0);
});

it('rechaza la apertura con una naturaleza fuera del enum', function () {
    Storage::fake('local');
    $semilla = naturalezaSemillaApertura();

    Sanctum::actingAs($semilla['ventanilla'], ['*']);

    $this->post('/api/expedientes', naturalezaPayloadApertura($semilla['reglamento']->id, 'MIXTA'), [
        'Accept' => 'application/json',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('naturaleza');

    expect(Expediente::count())->toBe(0);
});

it('persiste la naturaleza JURISDICCIONAL al abrir una causa', function () {
    Storage::fake('local');
    $semilla = naturalezaSemillaApertura();

    Sanctum::actingAs($semilla['ventanilla'], ['*']);

    $this->post('/api/expedientes', array_merge(
        naturalezaPayloadApertura($semilla['reglamento']->id, 'JURISDICCIONAL'),
        ['adjunto' => UploadedFile::fake()->create('denuncia.pdf', 100, 'application/pdf')],
    ))->assertStatus(201);

    expect(Expediente::first()->naturaleza)->toBe(Expediente::NATURALEZA_JURISDICCIONAL);
});

it('persiste la naturaleza ADMINISTRATIVA al abrir una causa', function () {
    Storage::fake('local');
    $semilla = naturalezaSemillaApertura();

    Sanctum::actingAs($semilla['ventanilla'], ['*']);

    $this->post('/api/expedientes', array_merge(
        naturalezaPayloadApertura($semilla['reglamento']->id, 'ADMINISTRATIVA'),
        ['adjunto' => UploadedFile::fake()->create('denuncia.pdf', 100, 'application/pdf')],
    ))->assertStatus(201);

    expect(Expediente::first()->naturaleza)->toBe(Expediente::NATURALEZA_ADMINISTRATIVA);
});

it('abre el reloj de ejecucion con 15 dias para una causa administrativa (RN-05)', function () {
    $semilla = naturalezaSemillaVistoBueno();

    $expediente = naturalezaCrearExpediente(
        $semilla['admitido']->id,
        $semilla['encargada']->id,
        $semilla['reglamento']->id,
        Expediente::NATURALEZA_ADMINISTRATIVA,
    );

    $tecnico = Usuario::factory()->create(['rol_id' => Rol::where('codigo', Rol::CODIGO_TECNICO)->firstOrFail()->id, 'activo' => true]);
    $catalogoCronograma = CatalogoActuado::where('codigo', 'ACT_CRONOGRAMA_TRABAJO')->firstOrFail();

    $expediente->update(['estado_actual_id' => CatalogoEstado::where('codigo', 'EN_PLANIFICACION')->firstOrFail()->id]);
    Asignacion::create([
        'expediente_id' => $expediente->id,
        'usuario_id' => $tecnico->id,
        'rol_id' => $tecnico->rol_id,
        'actuado_origen_id' => Actuado::create([
            'expediente_id' => $expediente->id,
            'catalogo_actuado_id' => $catalogoCronograma->id,
            'usuario_id' => $tecnico->id,
            'estado_nuevo_id' => $expediente->estado_actual_id,
            'contenido' => ['descripcion' => 'Asignación inicial de prueba'],
        ])->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);

    Sanctum::actingAs($tecnico, ['*']);

    Storage::fake('local');

    $this->post('/api/expedientes/'.$expediente->id.'/actuados', [
        'catalogo_actuado_id' => $catalogoCronograma->id,
        'adjunto' => UploadedFile::fake()->create('respaldo.pdf', 100, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertStatus(201);

    $plazo = Plazo::where('expediente_id', $expediente->id)
        ->where('tipo_plazo', 'EJECUCION')
        ->first();

    expect($plazo)->not->toBeNull()
        ->and($plazo->dias_habiles_otorgados)->toBe(15)
        ->and($plazo->estado)->toBe('VIGENTE');

    $esperado = app(PlazoCalculatorService::class)->calculateDueDate(now(), 15);
    expect($plazo->fecha_limite->toDateString())->toBe($esperado->toDateString());
});

it('abre el reloj de ejecucion con 10 dias para una causa jurisdiccional (regresion RN-05)', function () {
    $semilla = naturalezaSemillaVistoBueno();

    $expediente = naturalezaCrearExpediente(
        $semilla['admitido']->id,
        $semilla['encargada']->id,
        $semilla['reglamento']->id,
        Expediente::NATURALEZA_JURISDICCIONAL,
    );

    $tecnico = Usuario::factory()->create(['rol_id' => Rol::where('codigo', Rol::CODIGO_TECNICO)->firstOrFail()->id, 'activo' => true]);
    $catalogoCronograma = CatalogoActuado::where('codigo', 'ACT_CRONOGRAMA_TRABAJO')->firstOrFail();

    $expediente->update(['estado_actual_id' => CatalogoEstado::where('codigo', 'EN_PLANIFICACION')->firstOrFail()->id]);
    Asignacion::create([
        'expediente_id' => $expediente->id,
        'usuario_id' => $tecnico->id,
        'rol_id' => $tecnico->rol_id,
        'actuado_origen_id' => Actuado::create([
            'expediente_id' => $expediente->id,
            'catalogo_actuado_id' => $catalogoCronograma->id,
            'usuario_id' => $tecnico->id,
            'estado_nuevo_id' => $expediente->estado_actual_id,
            'contenido' => ['descripcion' => 'Asignación inicial de prueba'],
        ])->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);

    Sanctum::actingAs($tecnico, ['*']);

    Storage::fake('local');

    $this->post('/api/expedientes/'.$expediente->id.'/actuados', [
        'catalogo_actuado_id' => $catalogoCronograma->id,
        'adjunto' => UploadedFile::fake()->create('respaldo.pdf', 100, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertStatus(201);

    $plazo = Plazo::where('expediente_id', $expediente->id)
        ->where('tipo_plazo', 'EJECUCION')
        ->first();

    expect($plazo)->not->toBeNull()
        ->and($plazo->dias_habiles_otorgados)->toBe(10)
        ->and($plazo->estado)->toBe('VIGENTE');
});

it('bloquea con 422 el cronograma de un expediente sin naturaleza que intenta abrir ejecucion', function () {
    $semilla = naturalezaSemillaVistoBueno();

    $expediente = naturalezaCrearExpediente(
        $semilla['admitido']->id,
        $semilla['encargada']->id,
        $semilla['reglamento']->id,
        null,
    );

    $tecnico = Usuario::factory()->create(['rol_id' => Rol::where('codigo', Rol::CODIGO_TECNICO)->firstOrFail()->id, 'activo' => true]);
    $catalogoCronograma = CatalogoActuado::where('codigo', 'ACT_CRONOGRAMA_TRABAJO')->firstOrFail();

    $expediente->update(['estado_actual_id' => CatalogoEstado::where('codigo', 'EN_PLANIFICACION')->firstOrFail()->id]);
    Asignacion::create([
        'expediente_id' => $expediente->id,
        'usuario_id' => $tecnico->id,
        'rol_id' => $tecnico->rol_id,
        'actuado_origen_id' => Actuado::create([
            'expediente_id' => $expediente->id,
            'catalogo_actuado_id' => $catalogoCronograma->id,
            'usuario_id' => $tecnico->id,
            'estado_nuevo_id' => $expediente->estado_actual_id,
            'contenido' => ['descripcion' => 'Asignación inicial de prueba'],
        ])->id,
        'fecha_asignacion' => now(),
        'activa' => true,
    ]);

    Sanctum::actingAs($tecnico, ['*']);

    Storage::fake('local');

    $this->post('/api/expedientes/'.$expediente->id.'/actuados', [
        'catalogo_actuado_id' => $catalogoCronograma->id,
        'adjunto' => UploadedFile::fake()->create('respaldo.pdf', 100, 'application/pdf'),
    ], ['Accept' => 'application/json'])->assertStatus(422)
        ->assertJsonValidationErrors('naturaleza');

    expect(Plazo::where('expediente_id', $expediente->id)->where('tipo_plazo', 'EJECUCION')->exists())->toBeFalse();
});

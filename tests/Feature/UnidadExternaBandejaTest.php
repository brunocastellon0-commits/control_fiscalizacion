<?php

use App\Models\Actuado;
use App\Models\Adjunto;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\TransferenciaUnidad;
use App\Models\Unidad;
use App\Models\Usuario;
use App\Services\AdjuntoService;
use App\Services\TransferenciaUnidadService;
use App\Services\TransparenciaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        ->assertSee('Solo consulta')
        ->assertSee('Área')
        ->assertDontSee('>Naturaleza<', false);

    $this->actingAs($s['tecnico'])->get('/unidad/bandeja')->assertForbidden();
    $this->actingAs($s['tecnico'])->get("/unidad/bandeja/{$expediente->id}")->assertForbidden();
});

it('expone y permite descargar el PDF de la remisión solo a la unidad receptora', function () {
    Storage::fake('local');
    $s = ubeSemilla();

    $expediente = ubeExpediente($s, 'AJ');
    $transferencia = ubeRemitirA($expediente, $s, $s['unidadTransparencia']);

    // Actuado de la remisión con su adjunto (patrón de AdjuntoControllerTest).
    $catalogo = CatalogoActuado::create([
        'codigo' => 'ACT_UBE_REMISION',
        'nombre' => 'Remisión a unidad externa (prueba adjunto)',
        'fase' => 'TEST',
        'rol_id' => $s['encargada']->rol_id,
        'estado_destino_id' => $s['remitido']->id,
        'es_automatico' => false,
        'requiere_adjunto' => false,
    ]);
    $actuado = Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => $catalogo->id,
        'usuario_id' => $s['encargada']->id,
        'estado_nuevo_id' => $s['remitido']->id,
        'contenido' => ['descripcion' => 'Remisión con oficio adjunto'],
    ])->refresh();
    $transferencia->update(['actuado_id' => $actuado->id]);

    $adjunto = app(AdjuntoService::class)->guardarParaActuado(
        $actuado,
        UploadedFile::fake()->create('oficio_remision.pdf', 50, 'application/pdf'),
        $s['encargada'],
    );

    // La unidad receptora ve el adjunto en el detalle de solo lectura.
    Sanctum::actingAs($s['funcionario'], ['*']);
    $adjuntos = $this->getJson("/api/unidad/bandeja/{$expediente->id}")
        ->assertOk()
        ->json('data.transferencias.0.adjuntos');

    expect($adjuntos)->toHaveCount(1)
        ->and($adjuntos[0]['nombre_original'])->toBe('oficio_remision.pdf')
        ->and($adjuntos[0]['url_descarga'])->toBe('/api/adjuntos/'.$adjunto->id.'/descargar');

    // ...y lo descarga (200 con el nombre original en la descarga).
    $respuesta = $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertOk();
    expect($respuesta->headers->get('content-disposition') ?? '')->toContain('oficio_remision.pdf');

    // Otra unidad externa: 403 (la remisión no fue hacia su unidad).
    Sanctum::actingAs($s['ventanillaRd'], ['*']);
    $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertForbidden();

    // Usuario de Control y Fiscalización sin asignación: 403 (RF-03 intacto).
    Sanctum::actingAs($s['tecnico'], ['*']);
    $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertForbidden();
});

it('niega a la unidad externa descargar adjuntos sin vinculo con sus transferencias', function () {
    Storage::fake('local');
    $s = ubeSemilla();

    // Expediente ajeno a la unidad (no remitido): su actuado con adjunto.
    $ajeno = ubeExpediente($s, 'NX');
    $catalogo = CatalogoActuado::create([
        'codigo' => 'ACT_UBE_AJENO',
        'nombre' => 'Actuado ajeno (prueba adjunto)',
        'fase' => 'TEST',
        'rol_id' => $s['encargada']->rol_id,
        'estado_destino_id' => $s['evaluacion']->id,
        'es_automatico' => false,
        'requiere_adjunto' => false,
    ]);
    $actuado = Actuado::create([
        'expediente_id' => $ajeno->id,
        'catalogo_actuado_id' => $catalogo->id,
        'usuario_id' => $s['encargada']->id,
        'estado_nuevo_id' => $s['evaluacion']->id,
        'contenido' => ['descripcion' => 'Documento interno'],
    ])->refresh();
    $adjunto = app(AdjuntoService::class)->guardarParaActuado(
        $actuado,
        UploadedFile::fake()->create('interno.pdf', 30, 'application/pdf'),
        $s['encargada'],
    );

    Sanctum::actingAs($s['funcionario'], ['*']);
    $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertForbidden();

    // La Encargada sí mantiene el acceso histórico a cualquier adjunto.
    Sanctum::actingAs($s['encargada'], ['*']);
    $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertOk();
});

// ─── Tests de enriquecimiento CTR-10 (vista solo consulta) ────────────────────

/**
 * Crea la cadena completa de incompetencia:
 *   ACT_SOLICITUD_INCOMPETENCIA (con adjunto PDF) →
 *   ACT_VB_INCOMPETENCIA (aprobado, contenido.solicitud_actuado_id apunta al anterior) →
 *   TransferenciaUnidad REMISION (actuado_id = VB).
 *
 * @return array{expediente: Expediente, adjuntoSolicitud: Adjunto, transferencia: TransferenciaUnidad}
 */
function ubeCadenaIncompetencia(array $s): array
{
    $expediente = ubeExpediente($s, 'CI');

    $catalogoSolicitud = CatalogoActuado::firstOrCreate(
        ['codigo' => TransparenciaService::CODIGO_ACT_SOLICITUD],
        [
            'nombre' => 'Solicitud de incompetencia (prueba)',
            'fase' => 'EVALUACION',
            'rol_id' => $s['tecnico']->rol_id,
            'estado_destino_id' => $s['evaluacion']->id,
            'es_automatico' => false,
            'requiere_adjunto' => false,
        ]
    );

    $catalogoVb = CatalogoActuado::firstOrCreate(
        ['codigo' => TransparenciaService::CODIGO_ACT_VB],
        [
            'nombre' => 'Visto bueno de incompetencia (prueba)',
            'fase' => 'EVALUACION',
            'rol_id' => $s['encargada']->rol_id,
            'estado_destino_id' => $s['remitido']->id,
            'es_automatico' => false,
            'requiere_adjunto' => false,
        ]
    );

    $actuadoSolicitud = Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => $catalogoSolicitud->id,
        'usuario_id' => $s['tecnico']->id,
        'estado_nuevo_id' => $s['evaluacion']->id,
        'fecha_hora' => now()->subDays(3),
        'contenido' => [
            'tipo' => 'SOLICITUD_INCOMPETENCIA',
            'descripcion' => 'Motivo de prueba para la solicitud.',
            'unidad_destino_id' => $s['unidadTransparencia']->id,
            'plazos_suspendidos' => [],
        ],
    ])->refresh();

    $adjuntoSolicitud = app(AdjuntoService::class)->guardarParaActuado(
        $actuadoSolicitud,
        UploadedFile::fake()->create('solicitud_incompetencia.pdf', 40, 'application/pdf'),
        $s['tecnico'],
    );

    $actuadoVb = Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => $catalogoVb->id,
        'usuario_id' => $s['encargada']->id,
        'estado_nuevo_id' => $s['remitido']->id,
        'fecha_hora' => now()->subDays(1),
        'contenido' => [
            'via' => 'INCOMPETENCIA',
            'tipo' => 'REMISION_UNIDAD_INCOMPETENCIA',
            'aprobado' => true,
            'descripcion' => 'Motivo de prueba para el visto bueno.',
            'observaciones' => null,
            'unidad_destino_id' => $s['unidadTransparencia']->id,
            'plazos_suspendidos' => [],
            'solicitud_actuado_id' => $actuadoSolicitud->id,
        ],
    ])->refresh();

    $transferencia = TransferenciaUnidad::create([
        'expediente_id' => $expediente->id,
        'unidad_id' => $s['unidadTransparencia']->id,
        'tipo' => TransferenciaUnidadService::TIPO_REMISION,
        'actuado_id' => $actuadoVb->id,
        'motivo' => 'Motivo de prueba para la remisión.',
        'fecha' => now(),
        'estado_previo_id' => $s['evaluacion']->id,
    ]);

    $expediente->update(['estado_actual_id' => $s['remitido']->id]);

    return compact('expediente', 'adjuntoSolicitud', 'transferencia');
}

it('el detalle enriquecido expone unidad_origen, resumen de solicitud e historial de derivación', function () {
    Storage::fake('local');
    $s = ubeSemilla();

    ['expediente' => $expediente, 'adjuntoSolicitud' => $adjunto] = ubeCadenaIncompetencia($s);

    Sanctum::actingAs($s['funcionario'], ['*']);
    $datos = $this->getJson("/api/unidad/bandeja/{$expediente->id}")->assertOk()->json('data');

    // Datos generales enriquecidos.
    expect($datos['unidad_origen'])->toBe('Control y Fiscalización')
        ->and($datos['unidad_destino'])->toBe('Unidad de Transparencia');

    // Resumen de la solicitud de incompetencia.
    expect($datos['solicitud_incompetencia'])->not->toBeNull()
        ->and($datos['solicitud_incompetencia']['estado'])->toBe('aprobada')
        ->and($datos['solicitud_incompetencia']['motivo'])->toBe('Motivo de prueba para la solicitud.')
        ->and($datos['solicitud_incompetencia']['adjuntos'])->toHaveCount(1)
        ->and($datos['solicitud_incompetencia']['adjuntos'][0]['id'])->toBe($adjunto->id);

    // Historial en orden cronológico: solicitud → visto_bueno → remision.
    $tipos = collect($datos['historial_derivacion'])->pluck('tipo')->all();
    expect($tipos)->toContain('solicitud')
        ->toContain('visto_bueno')
        ->toContain('remision');

    // No exponer la clave actuados (contrato de test existente preservado).
    expect($datos)->not->toHaveKey('actuados');

    // El responsable del VB tiene rol ENCARGADA.
    $pasoVb = collect($datos['historial_derivacion'])->firstWhere('tipo', 'visto_bueno');
    expect($pasoVb['responsable']['rol']['codigo'])->toBe(Rol::CODIGO_ENCARGADA);
});

it('la vista web de detalle contiene las secciones enriquecidas', function () {
    $s = ubeSemilla();
    $expediente = ubeExpediente($s, 'VW2');
    ubeRemitirA($expediente, $s, $s['unidadTransparencia']);

    $this->actingAs($s['funcionario'])
        ->get("/unidad/bandeja/{$expediente->id}")
        ->assertOk()
        ->assertSee('Solo consulta')
        ->assertSee('Datos generales')
        ->assertSee('Motivo de la derivación')
        ->assertSee('Documentos de respaldo')
        ->assertSee('Historial de la derivación')
        ->assertSee('Remisión a su unidad');
});

it('permite a la unidad receptora descargar el PDF de la solicitud de incompetencia', function () {
    Storage::fake('local');
    $s = ubeSemilla();

    ['expediente' => $expediente, 'adjuntoSolicitud' => $adjunto] = ubeCadenaIncompetencia($s);

    // Unidad receptora: descarga normal (attachment).
    Sanctum::actingAs($s['funcionario'], ['*']);
    $respuesta = $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertOk();
    expect($respuesta->headers->get('content-disposition') ?? '')->toContain('solicitud_incompetencia.pdf');

    // Unidad receptora: ?inline=1 → Content-Disposition: inline.
    $inline = $this->get('/api/adjuntos/'.$adjunto->id.'/descargar?inline=1')->assertOk();
    expect($inline->headers->get('content-disposition') ?? '')->toContain('inline')
        ->and($inline->headers->get('content-type') ?? '')->toContain('application/pdf');

    // Otra unidad externa: 403.
    Sanctum::actingAs($s['ventanillaRd'], ['*']);
    $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertForbidden();

    // Usuario de Control sin asignación: 403.
    Sanctum::actingAs($s['tecnico'], ['*']);
    $this->get('/api/adjuntos/'.$adjunto->id.'/descargar')->assertForbidden();
});

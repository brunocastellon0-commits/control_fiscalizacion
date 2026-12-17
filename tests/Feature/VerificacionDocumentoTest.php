<?php

use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\RolSeeder;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->seed(RolSeeder::class);
});

function crearUsuarioVerificacion(): Usuario
{
    $rol = Rol::where('codigo', Rol::CODIGO_TECNICO)->firstOrFail();

    return Usuario::factory()->create(['rol_id' => $rol->id, 'activo' => true]);
}

function crearExpedienteVerificacion(string $codigoEstado, string $nombreEstado, array $atributos = []): Expediente
{
    $reglamento = Reglamento::factory()->create();
    $estado = CatalogoEstado::firstOrCreate(
        ['codigo' => $codigoEstado],
        ['nombre' => $nombreEstado],
    );

    return Expediente::create(array_merge([
        'nured_code' => '2026-'.fake()->unique()->numerify('#####'),
        'via' => Expediente::VIA_INGRESO_VERBAL,
        'reglamento_id' => $reglamento->id,
        'estado_actual_id' => $estado->id,
        'resumen_hechos' => 'Resumen sensible que no debe mostrarse.',
        'fecha_ingreso' => now(),
        'creado_por' => crearUsuarioVerificacion()->id,
    ], $atributos));
}

it('muestra el estado publico del tramite en la verificacion del documento', function (string $codigoEstado, string $nombreEstado, string $etiquetaEsperada) {
    $expediente = crearExpedienteVerificacion($codigoEstado, $nombreEstado);

    $url = URL::signedRoute('documentos.verificar', [
        'nured' => $expediente->nured_code,
        'tipo' => 'boleta',
    ]);

    $response = $this->get($url);

    $response->assertOk();
    $response->assertSee('Estado del trámite');
    $response->assertSee($etiquetaEsperada);
    $response->assertDontSee($codigoEstado);
    $response->assertDontSee('Resumen sensible que no debe mostrarse.');
})->with([
    'recepcionado en ventanilla' => ['PENDIENTE_SORTEO', 'Pendiente de Sorteo', 'Recepcionado en ventanilla'],
    'pendiente de aprobacion' => ['EN_EVALUACION', 'En Evaluación', 'Pendiente de aprobación'],
    'observado' => ['OBSERVADO', 'Observado', 'Observado'],
    'rechazado' => ['RECHAZADO', 'Rechazado', 'Rechazado'],
    'aprobado en proceso' => ['EN_EJECUCION', 'En Ejecución', 'Aprobado / en proceso'],
    'concluido cerrado' => ['CONCLUIDO_REMITIDO', 'Concluido y Remitido', 'Proceso concluido / caso cerrado'],
]);

it('rechaza la verificacion sin firma valida', function () {
    $expediente = crearExpedienteVerificacion('PENDIENTE_SORTEO', 'Pendiente de Sorteo');

    $this->get(route('documentos.verificar', [
        'nured' => $expediente->nured_code,
        'tipo' => 'boleta',
    ]))->assertForbidden();
});

it('responde 404 cuando el expediente no existe pero mantiene datos limitados', function () {
    $url = URL::signedRoute('documentos.verificar', [
        'nured' => 'NURED-INEXISTENTE',
        'tipo' => 'boleta',
    ]);

    $response = $this->get($url);

    $response->assertNotFound();
    $response->assertSee('Documento no disponible');
    $response->assertSee('NURED-INEXISTENTE');
    $response->assertDontSee('Estado del trámite');
});

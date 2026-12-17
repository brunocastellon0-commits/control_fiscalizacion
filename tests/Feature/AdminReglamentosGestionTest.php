<?php

use App\Models\Reglamento;
use App\Models\ReglamentoAuditoria;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Storage::fake('local');
});

function reglamentoAdminUsuario(string $codigoRol): Usuario
{
    $rol = Rol::factory()->create(['codigo' => $codigoRol]);

    return Usuario::factory()->create([
        'rol_id' => $rol->id,
        'activo' => true,
    ]);
}

test('el admin puede crear un reglamento en borrador con rol de sorteo y auditoria', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $tecnico = Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO]);

    Sanctum::actingAs($admin, ['*']);

    $response = $this->postJson('/api/admin/reglamentos', [
        'codigo' => 'AC_022_2018',
        'nombre' => 'Reglamento de fiscalización jurisdiccional',
        'version' => '1.0',
        'vigente_desde' => '2018-01-01',
        'rol_sorteo_id' => $tecnico->id,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.codigo', 'AC_022_2018')
        ->assertJsonPath('data.estado_publicacion', Reglamento::ESTADO_BORRADOR)
        ->assertJsonPath('data.rol_sorteo.codigo', Rol::CODIGO_TECNICO);

    $reglamento = Reglamento::query()->where('codigo', 'AC_022_2018')->firstOrFail();

    expect(ReglamentoAuditoria::query()->where('reglamento_id', $reglamento->id)->where('accion', ReglamentoAuditoria::ACCION_CREAR)->exists())->toBeTrue();
});

test('el pdf adjuntado al crear el borrador queda disponible al configurar el reglamento', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);

    Sanctum::actingAs($admin, ['*']);

    $this->postJson('/api/admin/reglamentos', [
        'codigo' => 'AC_023_2018',
        'nombre' => 'Reglamento con PDF inicial',
        'version' => '1.0',
        'vigente_desde' => '2018-01-01',
        'documento' => UploadedFile::fake()->createWithContent('normativa.pdf', '%PDF-1.4 contenido de prueba'),
    ])
        ->assertCreated()
        ->assertJsonPath('data.documento.nombre_original', 'normativa.pdf');

    $reglamento = Reglamento::query()->where('codigo', 'AC_023_2018')->firstOrFail();

    expect($reglamento->documento_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists($reglamento->documento_path))->toBeTrue();

    $this->getJson("/api/admin/reglamentos/{$reglamento->id}")
        ->assertOk()
        ->assertJsonPath('data.documento.nombre_original', 'normativa.pdf')
        ->assertJsonPath('data.documento.sha256', $reglamento->documento_sha256);
});

test('el admin puede adjuntar el pdf normativo al borrador', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $reglamento = Reglamento::factory()->create([
        'estado_publicacion' => Reglamento::ESTADO_BORRADOR,
        'activo' => false,
    ]);

    Sanctum::actingAs($admin, ['*']);

    $response = $this->postJson("/api/admin/reglamentos/{$reglamento->id}/documento", [
        'documento' => UploadedFile::fake()->createWithContent('reglamento.pdf', '%PDF-1.4 contenido de prueba'),
    ]);

    $response->assertOk()->assertJsonPath('data.documento.nombre_original', 'reglamento.pdf');

    $reglamento->refresh();
    expect($reglamento->documento_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists($reglamento->documento_path))->toBeTrue();
});

test('un rol operativo no puede crear reglamentos', function (): void {
    $tecnico = reglamentoAdminUsuario(Rol::CODIGO_TECNICO);

    Sanctum::actingAs($tecnico, ['*']);

    $this->postJson('/api/admin/reglamentos', [
        'codigo' => 'AC_054_2018',
        'nombre' => 'Reglamento de auditoría jurídica',
        'version' => '1.0',
        'vigente_desde' => '2018-01-01',
    ])->assertForbidden();
});

test('el admin puede abrir el listado y el detalle de reglamentos', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $reglamento = Reglamento::factory()->create([
        'estado_publicacion' => Reglamento::ESTADO_BORRADOR,
        'activo' => false,
    ]);

    $this->actingAs($admin)
        ->get('/administrador/reglamentos')
        ->assertSuccessful()
        ->assertSee('Crear reglamento', false);

    $this->actingAs($admin)
        ->get("/administrador/reglamentos/{$reglamento->id}")
        ->assertSuccessful()
        ->assertSee('Configuración de reglamento', false);
});

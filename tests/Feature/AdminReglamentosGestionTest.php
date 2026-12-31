<?php

use App\Models\CatalogoActuado;
use App\Models\Reglamento;
use App\Models\ReglamentoAuditoria;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

function reglamentoAdminCatalogoActuado(?int $reglamentoId = null): CatalogoActuado
{
    return CatalogoActuado::create([
        'codigo' => 'ACT_TEST_'.Str::uuid(),
        'nombre' => 'Actuado de prueba',
        'fase' => 'ADMISIBILIDAD',
        'rol_id' => null,
        'reglamento_id' => $reglamentoId,
        'es_automatico' => false,
        'requiere_adjunto' => false,
        'activo' => true,
        'orden' => 0,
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

test('al crear una version copia los permisos del reglamento origen de los actuados compartidos', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $origen = Reglamento::factory()->create([
        'estado_publicacion' => Reglamento::ESTADO_PUBLICADO,
        'vigente_desde' => '2020-01-01',
        'vigente_hasta' => '2026-12-31',
    ]);
    $otroReglamento = Reglamento::factory()->create();
    $rol = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_JURIDICO]);
    $catalogoActuado = reglamentoAdminCatalogoActuado();

    DB::table('catalogo_actuado_roles')->insert([
        ['catalogo_actuado_id' => $catalogoActuado->id, 'rol_id' => $rol->id, 'reglamento_id' => $origen->id],
        ['catalogo_actuado_id' => $catalogoActuado->id, 'rol_id' => $rol->id, 'reglamento_id' => $otroReglamento->id],
    ]);

    Sanctum::actingAs($admin, ['*']);

    $response = $this->postJson("/api/admin/reglamentos/{$origen->id}/nueva-version", [
        'version' => '2.0',
        'vigente_desde' => '2027-01-01',
    ])->assertCreated();

    $nueva = Reglamento::query()->findOrFail($response->json('data.id'));

    $this->assertDatabaseHas('catalogo_actuado_roles', [
        'catalogo_actuado_id' => $catalogoActuado->id,
        'rol_id' => $rol->id,
        'reglamento_id' => $nueva->id,
    ]);
    $this->assertDatabaseHas('catalogo_actuado_roles', [
        'catalogo_actuado_id' => $catalogoActuado->id,
        'rol_id' => $rol->id,
        'reglamento_id' => $otroReglamento->id,
    ]);
    expect(CatalogoActuado::query()->whereKey($catalogoActuado->id)->count())->toBe(1);
});

test('el admin ve los actuados compartidos asignados al reglamento filtrado', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $reglamento = Reglamento::factory()->create();
    $otroReglamento = Reglamento::factory()->create();
    $rol = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_JURIDICO]);
    $rolGeneral = Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO]);
    $catalogoActuado = reglamentoAdminCatalogoActuado();

    DB::table('catalogo_actuado_roles')->insert([
        ['catalogo_actuado_id' => $catalogoActuado->id, 'rol_id' => $rol->id, 'reglamento_id' => $reglamento->id],
        ['catalogo_actuado_id' => $catalogoActuado->id, 'rol_id' => $rol->id, 'reglamento_id' => $otroReglamento->id],
        ['catalogo_actuado_id' => $catalogoActuado->id, 'rol_id' => $rolGeneral->id, 'reglamento_id' => null],
    ]);

    Sanctum::actingAs($admin, ['*']);

    $response = $this->getJson("/api/admin/catalogo-actuados?reglamento_id={$reglamento->id}")
        ->assertOk()
        ->assertJsonFragment(['codigo' => $catalogoActuado->codigo]);
    $actuadoListado = collect($response->json('data'))->firstWhere('id', $catalogoActuado->id);
    $rolesAsignados = collect($actuadoListado['roles_asignados']);

    expect($rolesAsignados)->toHaveCount(2)
        ->and($rolesAsignados->pluck('reglamento_id')->all())->toContain($reglamento->id)
        ->and($rolesAsignados->pluck('reglamento_id')->all())->not->toContain($otroReglamento->id)
        ->and($actuadoListado['roles_asignados_completos'])->toHaveCount(3);

    $this->getJson("/api/admin/reglamentos/{$reglamento->id}")
        ->assertOk()
        ->assertJsonPath('data.conteos.actuados', 1);
});

test('el admin no puede cambiar permisos vinculados a un reglamento congelado', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $reglamento = Reglamento::factory()->create(['estado_publicacion' => Reglamento::ESTADO_PUBLICADO]);
    $rol = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_JURIDICO]);
    $catalogoActuado = reglamentoAdminCatalogoActuado();

    DB::table('catalogo_actuado_roles')->insert([
        'catalogo_actuado_id' => $catalogoActuado->id,
        'rol_id' => $rol->id,
        'reglamento_id' => $reglamento->id,
    ]);

    Sanctum::actingAs($admin, ['*']);

    $this->putJson("/api/admin/catalogo-actuados/{$catalogoActuado->id}", [
        'roles_asignados' => [],
    ])->assertUnprocessable();

    $this->assertDatabaseHas('catalogo_actuado_roles', [
        'catalogo_actuado_id' => $catalogoActuado->id,
        'rol_id' => $rol->id,
        'reglamento_id' => $reglamento->id,
    ]);
});

test('el admin puede editar permisos del borrador sin alterar los de una version congelada', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $reglamentoCongelado = Reglamento::factory()->create(['estado_publicacion' => Reglamento::ESTADO_PUBLICADO]);
    $reglamentoBorrador = Reglamento::factory()->create(['estado_publicacion' => Reglamento::ESTADO_BORRADOR]);
    $rolCongelado = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_JURIDICO]);
    $rolBorrador = Rol::factory()->create(['codigo' => Rol::CODIGO_TECNICO]);
    $rolBorradorNuevo = Rol::factory()->create(['codigo' => Rol::CODIGO_AUD_FINANCIERO]);
    $catalogoActuado = reglamentoAdminCatalogoActuado();

    DB::table('catalogo_actuado_roles')->insert([
        ['catalogo_actuado_id' => $catalogoActuado->id, 'rol_id' => $rolCongelado->id, 'reglamento_id' => $reglamentoCongelado->id],
        ['catalogo_actuado_id' => $catalogoActuado->id, 'rol_id' => $rolBorrador->id, 'reglamento_id' => $reglamentoBorrador->id],
    ]);

    Sanctum::actingAs($admin, ['*']);

    $this->putJson("/api/admin/catalogo-actuados/{$catalogoActuado->id}", [
        'roles_asignados' => [
            ['rol_id' => $rolCongelado->id, 'reglamento_id' => $reglamentoCongelado->id],
            ['rol_id' => $rolBorradorNuevo->id, 'reglamento_id' => $reglamentoBorrador->id],
        ],
    ])->assertOk();

    $this->assertDatabaseHas('catalogo_actuado_roles', [
        'catalogo_actuado_id' => $catalogoActuado->id,
        'rol_id' => $rolCongelado->id,
        'reglamento_id' => $reglamentoCongelado->id,
    ]);
    $this->assertDatabaseHas('catalogo_actuado_roles', [
        'catalogo_actuado_id' => $catalogoActuado->id,
        'rol_id' => $rolBorradorNuevo->id,
        'reglamento_id' => $reglamentoBorrador->id,
    ]);
    $this->assertDatabaseMissing('catalogo_actuado_roles', [
        'catalogo_actuado_id' => $catalogoActuado->id,
        'rol_id' => $rolBorrador->id,
        'reglamento_id' => $reglamentoBorrador->id,
    ]);
});

test('rechaza con validacion clonar actuados exclusivos con codigo unico global', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $origen = Reglamento::factory()->create([
        'estado_publicacion' => Reglamento::ESTADO_PUBLICADO,
        'vigente_desde' => '2020-01-01',
        'vigente_hasta' => '2026-12-31',
    ]);
    $catalogoActuado = reglamentoAdminCatalogoActuado($origen->id);

    Sanctum::actingAs($admin, ['*']);

    $this->postJson("/api/admin/reglamentos/{$origen->id}/nueva-version", [
        'version' => '2.0',
        'vigente_desde' => '2027-01-01',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('reglamento');

    $this->assertDatabaseMissing('reglamentos', ['codigo' => $origen->codigo, 'version' => '2.0']);
    $this->assertModelExists($catalogoActuado);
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

test('el gestor de parametros de plazo y el detalle del reglamento comparten la misma interfaz', function (): void {
    $admin = reglamentoAdminUsuario(Rol::CODIGO_ADMIN);
    $reglamento = Reglamento::factory()->create([
        'estado_publicacion' => Reglamento::ESTADO_BORRADOR,
        'activo' => false,
    ]);

    $this->actingAs($admin)
        ->get('/administrador/parametros')
        ->assertSuccessful()
        ->assertSee('parametrosPlazoFactory({})', false)
        ->assertSee('Clasificación del plazo', false)
        ->assertSee('bg-gray-50 text-slate-600', false)
        ->assertDontSee('Base legal / nota', false)
        ->assertDontSee('precargarPlantilla', false);

    $this->actingAs($admin)
        ->get("/administrador/reglamentos/{$reglamento->id}")
        ->assertSuccessful()
        ->assertSee('parametrosPlazoFactory({reglamentoId})', false)
        ->assertSee(':congelado="!!reglamento?.esta_congelado"', false)
        ->assertSee('Clasificación del plazo', false)
        ->assertSee('bg-[#0F4C3A] text-white', false)
        ->assertSee('Base legal / nota', false)
        ->assertDontSee('precargarPlantilla', false)
        ->assertDontSee('x-model="formPlazo.base_legal"', false);
});

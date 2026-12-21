<?php

use App\Models\Actuado;
use App\Models\CatalogoActuado;
use App\Models\CatalogoEstado;
use App\Models\Expediente;
use App\Models\Reglamento;
use App\Models\Rol;
use App\Models\Usuario;
use Laravel\Sanctum\Sanctum;

function estadoAdminUsuario(string $codigoRol): Usuario
{
    $rol = Rol::factory()->create(['codigo' => $codigoRol]);

    return Usuario::factory()->create(['rol_id' => $rol->id, 'activo' => true]);
}

it('requiere autenticación y rol administrador para administrar el catálogo', function () {
    $this->getJson('/api/admin/catalogo-estados')->assertUnauthorized();

    Sanctum::actingAs(estadoAdminUsuario(Rol::CODIGO_AUD_JURIDICO), ['*']);

    $this->getJson('/api/admin/catalogo-estados')->assertForbidden();
});

it('lista estados almacenados incluyendo inactivos y permite buscarlos por código o nombre', function () {
    $admin = estadoAdminUsuario(Rol::CODIGO_ADMIN);
    $inactivo = CatalogoEstado::factory()->create([
        'codigo' => 'ESTADO_BUSQUEDA',
        'nombre' => 'Coincidencia de catálogo',
        'activo' => false,
    ]);
    CatalogoEstado::factory()->create(['codigo' => 'OTRO_ESTADO', 'nombre' => 'Sin coincidencia']);

    Sanctum::actingAs($admin, ['*']);

    $this->getJson('/api/admin/catalogo-estados?buscar=Coincidencia')
        ->assertOk()
        ->assertJsonPath('data.0.id', $inactivo->id)
        ->assertJsonPath('data.0.activo', false);
});

it('crea y edita estados conservando la jerarquía y sus campos de catálogo', function () {
    $admin = estadoAdminUsuario(Rol::CODIGO_ADMIN);
    Sanctum::actingAs($admin, ['*']);

    $padre = CatalogoEstado::factory()->create(['codigo' => 'ESTADO_PADRE']);

    $creado = $this->postJson('/api/admin/catalogo-estados', [
        'codigo' => 'ESTADO_HIJO',
        'nombre' => 'Estado hijo',
        'estado_padre_id' => $padre->id,
        'es_final' => true,
        'activo' => true,
        'es_critico' => false,
    ])->assertCreated()->json('data');

    $this->putJson('/api/admin/catalogo-estados/'.$creado['id'], [
        'nombre' => 'Estado hijo actualizado',
        'estado_padre_id' => null,
        'es_final' => false,
        'activo' => true,
        'es_critico' => false,
    ])->assertOk()
        ->assertJsonPath('data.nombre', 'Estado hijo actualizado')
        ->assertJsonPath('data.estado_padre_id', null)
        ->assertJsonPath('data.es_final', false);
});

it('rechaza códigos duplicados y jerarquías propias o circulares', function () {
    $admin = estadoAdminUsuario(Rol::CODIGO_ADMIN);
    Sanctum::actingAs($admin, ['*']);

    $padre = CatalogoEstado::factory()->create(['codigo' => 'ESTADO_PADRE_CICLO']);
    $hijo = CatalogoEstado::factory()->create([
        'codigo' => 'ESTADO_HIJO_CICLO',
        'estado_padre_id' => $padre->id,
    ]);

    $this->postJson('/api/admin/catalogo-estados', [
        'codigo' => 'ESTADO_PADRE_CICLO',
        'nombre' => 'Código repetido',
    ])->assertUnprocessable()->assertJsonValidationErrors('codigo');

    $this->putJson('/api/admin/catalogo-estados/'.$padre->id, [
        'nombre' => $padre->nombre,
        'estado_padre_id' => $hijo->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('estado_padre_id');

    $this->putJson('/api/admin/catalogo-estados/'.$padre->id, [
        'nombre' => $padre->nombre,
        'estado_padre_id' => $padre->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('estado_padre_id');
});

it('impide desactivar o eliminar estados críticos o referenciados por transiciones', function () {
    $admin = estadoAdminUsuario(Rol::CODIGO_ADMIN);
    Sanctum::actingAs($admin, ['*']);

    $estadoCritico = CatalogoEstado::factory()->create([
        'codigo' => 'ESTADO_CRITICO_ADMIN',
        'es_critico' => true,
    ]);
    $estadoReferenciado = CatalogoEstado::factory()->create(['codigo' => 'ESTADO_TRANSICION_ADMIN']);
    $estadoDestino = CatalogoEstado::factory()->create(['codigo' => 'ESTADO_DESTINO_ADMIN']);
    $creador = Usuario::factory()->create();
    $expediente = Expediente::create([
        'nurej_code' => 'EST-'.fake()->unique()->numberBetween(100000, 999999),
        'via' => 'INGRESO_VERBAL',
        'reglamento_id' => Reglamento::factory()->create()->id,
        'estado_actual_id' => $estadoDestino->id,
        'fecha_ingreso' => now(),
        'creado_por' => $creador->id,
    ]);
    $tipoActuado = CatalogoActuado::create([
        'codigo' => 'ACT_HISTORIAL_ESTADO_ADMIN',
        'nombre' => 'Actuado de prueba histórica',
        'fase' => 'REGISTRO',
    ]);
    Actuado::create([
        'expediente_id' => $expediente->id,
        'catalogo_actuado_id' => $tipoActuado->id,
        'usuario_id' => $creador->id,
        'estado_anterior_id' => $estadoReferenciado->id,
        'estado_nuevo_id' => $estadoDestino->id,
        'contenido' => ['descripcion' => 'Referencia de estado en historial'],
    ]);
    CatalogoActuado::create([
        'codigo' => 'ACT_ESTADO_ADMIN',
        'nombre' => 'Actuado de prueba administrativa',
        'fase' => 'REGISTRO',
        'estado_origen_id' => $estadoReferenciado->id,
    ]);

    $this->putJson('/api/admin/catalogo-estados/'.$estadoCritico->id, [
        'nombre' => $estadoCritico->nombre,
        'activo' => false,
    ])->assertUnprocessable()->assertJsonValidationErrors('activo');

    $this->deleteJson('/api/admin/catalogo-estados/'.$estadoCritico->id)
        ->assertUnprocessable()->assertJsonValidationErrors('estado');

    $this->putJson('/api/admin/catalogo-estados/'.$estadoReferenciado->id, [
        'nombre' => $estadoReferenciado->nombre,
        'activo' => false,
    ])->assertUnprocessable()->assertJsonValidationErrors('activo');

    $this->deleteJson('/api/admin/catalogo-estados/'.$estadoReferenciado->id)
        ->assertUnprocessable()->assertJsonValidationErrors('estado');

    expect($estadoReferenciado->fresh()->activo)->toBeTrue()
        ->and(Actuado::query()->where('estado_anterior_id', $estadoReferenciado->id)->exists())->toBeTrue()
        ->and($estadoReferenciado->actuadosOrigen()->first()->estado_origen_id)->toBe($estadoReferenciado->id);
});

it('solo permite desactivar estados sin dependencias jerárquicas', function () {
    Sanctum::actingAs(estadoAdminUsuario(Rol::CODIGO_ADMIN), ['*']);

    $independiente = CatalogoEstado::factory()->create(['codigo' => 'ESTADO_SIN_HIJOS']);
    $padre = CatalogoEstado::factory()->create(['codigo' => 'ESTADO_CON_HIJOS']);
    CatalogoEstado::factory()->create([
        'codigo' => 'SUBESTADO_DEPENDIENTE',
        'estado_padre_id' => $padre->id,
    ]);

    $this->putJson('/api/admin/catalogo-estados/'.$independiente->id, [
        'nombre' => $independiente->nombre,
        'activo' => false,
    ])->assertOk()->assertJsonPath('data.activo', false);

    $this->putJson('/api/admin/catalogo-estados/'.$padre->id, [
        'nombre' => $padre->nombre,
        'activo' => false,
    ])->assertUnprocessable()->assertJsonValidationErrors('activo');

    expect($padre->fresh()->activo)->toBeTrue();
});

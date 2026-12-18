<?php

use App\Models\Rol;
use App\Models\Unidad;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function paso1WebCrearUsuarioActivo(string $rolCodigo, string $username, string $unidadCodigo = Unidad::CODIGO_CONTROL): Usuario
{
    $factory = Usuario::factory();

    if ($unidadCodigo !== Unidad::CODIGO_CONTROL) {
        $factory = $factory->deUnidad($unidadCodigo);
    }

    return $factory->create([
        'username' => $username,
        'password_hash' => Hash::make('password'),
        'activo' => true,
        'rol_id' => Rol::factory()->create(['codigo' => $rolCodigo])->id,
    ]);
}

it('redirige la raíz al login cuando no hay sesión web', function () {
    get('/')->assertRedirect(route('login'));

    get('/login')->assertOk();
});

it('redirige a usuarios autenticados desde raíz y login hacia su bandeja sin bucles', function (string $rolCodigo, string $unidadCodigo, string $rutaEsperada) {
    $usuario = paso1WebCrearUsuarioActivo($rolCodigo, 'user_'.strtolower($rolCodigo), $unidadCodigo);
    $destino = route($rutaEsperada);

    actingAs($usuario)->get('/')->assertRedirect($destino);
    actingAs($usuario)->get('/login')->assertRedirect($destino);
    actingAs($usuario)->get($destino)->assertOk();
})->with([
    'administrador' => [Rol::CODIGO_ADMIN, Unidad::CODIGO_CONTROL, 'administrador.dashboard'],
    'encargada' => [Rol::CODIGO_ENCARGADA, Unidad::CODIGO_CONTROL, 'encargada.dashboard'],
    'ventanilla' => [Rol::CODIGO_VENTANILLA, Unidad::CODIGO_CONTROL, 'ventanilla.aperturas'],
    'tecnico' => [Rol::CODIGO_TECNICO, Unidad::CODIGO_CONTROL, 'expedientes.bandeja'],
    'auditor juridico' => [Rol::CODIGO_AUD_JURIDICO, Unidad::CODIGO_CONTROL, 'expedientes.bandeja'],
    'auditor financiero' => [Rol::CODIGO_AUD_FINANCIERO, Unidad::CODIGO_CONTROL, 'expedientes.bandeja'],
    'unidad externa' => [Rol::CODIGO_FUNCIONARIO_TRANSPARENCIA, 'TRANSPARENCIA', 'unidad.bandeja'],
    'ventanilla distrital' => [Rol::CODIGO_VENTANILLA, 'REPRESENTACION_DISTRITAL', 'unidad.bandeja'],
]);

it('redirige a la vista de login cuando no hay sesión web', function () {
    get('/expedientes')->assertRedirect(route('login'));

    get('/bandeja/sorteo')->assertRedirect(route('login'));

    get('/expedientes/nuevo')->assertRedirect(route('login'));
});

it('carga la bandeja de entrada con sesión web autenticada', function () {
    $usuario = paso1WebCrearUsuarioActivo(Rol::CODIGO_TECNICO, 'operador_tec');

    actingAs($usuario)
        ->get('/expedientes')
        ->assertOk()
        ->assertSee('Bandeja de entrada');
});

it('carga la bandeja de sorteo solo con sesión web autenticada', function () {
    $usuario = paso1WebCrearUsuarioActivo(Rol::CODIGO_ENCARGADA, 'encargada_web');

    actingAs($usuario)
        ->get('/bandeja/sorteo')
        ->assertOk()
        ->assertSee('Sorteo de expedientes');
});

it('deniega 403 a un operador en la bandeja de sorteo de la encargada', function () {
    $usuario = paso1WebCrearUsuarioActivo(Rol::CODIGO_TECNICO, 'operador_sorteo');

    $this->withHeader('Accept', 'application/json');
    actingAs($usuario)->get('/bandeja/sorteo')->assertForbidden();
});

it('deniega 403 a la encargada en la bandeja operativa de /expedientes', function () {
    $usuario = paso1WebCrearUsuarioActivo(Rol::CODIGO_ENCARGADA, 'enc_bajo_expedientes');

    $this->withHeader('Accept', 'application/json');
    actingAs($usuario)->get('/expedientes')->assertForbidden();
});

it('carga la apertura de causa solo con sesión web autenticada y rol ventanilla', function () {
    $usuario = paso1WebCrearUsuarioActivo(Rol::CODIGO_VENTANILLA, 'ventanilla_apertura');

    actingAs($usuario)
        ->get('/expedientes/nuevo')
        ->assertOk()
        ->assertSee('Apertura de causa');
});

it('deniega 403 al tecnico en la apertura de causa', function () {
    $usuario = paso1WebCrearUsuarioActivo(Rol::CODIGO_TECNICO, 'tecnico_apertura_denegado');

    $this->withHeader('Accept', 'application/json');
    actingAs($usuario)->get('/expedientes/nuevo')->assertForbidden();
});

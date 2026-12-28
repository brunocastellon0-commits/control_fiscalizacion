<?php

use App\Http\Controllers\Administrador\CatalogoActuadosController;
use App\Http\Controllers\Administrador\DashboardController;
use App\Http\Controllers\Administrador\FeriadosController;
use App\Http\Controllers\Administrador\MonitoreoController;
use App\Http\Controllers\Administrador\RequisitosController;
use App\Http\Controllers\Administrador\UsuariosController;
use App\Http\Controllers\Encargada\DashboardController as EncargadaDashboardController;
use App\Http\Controllers\Encargada\EncargadaBandejaController;
use App\Http\Controllers\Encargada\EncargadaHistorialController;
use App\Http\Controllers\ExpedienteController;
use App\Http\Controllers\Financiero\FinancieroDashboardController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\VerificacionDocumentoController;
use App\Http\Controllers\WorkstationController;
use App\Http\Middleware\EnsureAdmin;
use App\Models\Rol;
use App\Models\Unidad;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Rutas web (cargas la vista login)
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect('/login');
    }

    $usuario = auth()->user()->loadMissing(['rol', 'unidad']);
    $rol = $usuario->rol?->codigo;
    $unidad = $usuario->unidad?->codigo;

    if ($unidad !== null && $unidad !== Unidad::CODIGO_CONTROL) {
        return redirect('/expedientes');
    }

    return match ($rol) {
        Rol::CODIGO_ADMIN => redirect('/administrador/dashboard'),
        Rol::CODIGO_ENCARGADA => redirect('/encargada/dashboard'),
        Rol::CODIGO_VENTANILLA => redirect('/ventanilla/aperturas'),
        default => redirect('/expedientes'),
    };
})->name('home');

// Login
Route::get('/login', function () {
    return view('auth.login');
})->middleware('guest')->name('login');

Route::get('/verificar/documento/{nured}/{tipo}', VerificacionDocumentoController::class)
    ->middleware('signed')
    ->name('documentos.verificar');

/*
|--------------------------------------------------------------------------
| PANEL VENTANILLA
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/expedientes/nuevo', function () {
        return view('expedientes.apertura');
    })->name('ventanilla.apertura.create');

    Route::get('/ventanilla/aperturas', [WorkstationController::class, 'historialAperturas'])
        ->name('ventanilla.aperturas.index');

    Route::get('/ventanilla/aperturas/{expediente}', [WorkstationController::class, 'detalleApertura'])
        ->name('ventanilla.aperturas.show');
});

/*
|--------------------------------------------------------------------------
| DASHBOARD ADMINISTRATIVO - FINANCIERO
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->prefix('financiero')->group(function () {
    Route::get('/dashboard', [FinancieroDashboardController::class, 'index'])
        ->name('financiero.dashboard');
});

// Backwards-compatible route without prefix
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard-financiero', [FinancieroDashboardController::class, 'index']);
});

/*
|--------------------------------------------------------------------------
| ENCARGADA / VENTANILLA
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/bandeja/sorteo', [WorkstationController::class, 'bandejaSorteo'])
        ->name('expedientes.bandeja-sorteo');

    Route::get('/encargada/bandeja-supervision', [EncargadaBandejaController::class, 'index'])
        ->name('encargada.bandeja.index');

    Route::get('/encargada/dashboard', [EncargadaDashboardController::class, 'index'])
        ->name('encargada.dashboard');

    Route::get('/encargada/historial', [EncargadaHistorialController::class, 'index'])
        ->name('encargada.historial.index');

    Route::get('/encargada/historial/{expediente}', [EncargadaHistorialController::class, 'show'])
        ->name('encargada.historial.show');

    Route::get('/operativo/historial', [WorkstationController::class, 'historialOperativo'])
        ->name('operativo.historial.index');

    Route::get('/operativo/historial/{expediente}', [WorkstationController::class, 'detalleHistorialOperativo'])
        ->name('operativo.historial.show');
});

/*
|--------------------------------------------------------------------------
| ADMINISTRADOR
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureAdmin::class])
    ->prefix('administrador')
    ->name('administrador.')
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/usuarios', [UsuariosController::class, 'index'])
            ->name('usuarios');

        Route::get('/feriados', [FeriadosController::class, 'index'])
            ->name('feriados');

        Route::get('/requisitos', [RequisitosController::class, 'index'])
            ->name('requisitos');

        Route::get('/actuados', [CatalogoActuadosController::class, 'index'])
            ->name('actuados');

        Route::get('/reglamentos', function () {
            return view('administrador.reglamentos');
        })->name('reglamentos');

        Route::get('/reglamentos/{reglamento}', function () {
            return view('administrador.reglamento-detalle');
        })->name('reglamentos.show');

        Route::get('/estados', function () {
            return view('administrador.estados');
        })->name('estados');

        Route::get('/tipos-plazo', function () {
            return view('administrador.tipos-plazo');
        })->name('tipos-plazo');

        Route::get('/parametros', function () {
            return view('administrador.parametros');
        })->name('parametros');

        Route::get('/monitoreo', [MonitoreoController::class, 'index'])
            ->name('monitoreo');
    });

// Vista: Bandeja de entrada (requiere sesión activa; el acceso a datos se protege en /api)
Route::middleware(['auth'])->group(function () {
    Route::get('/expedientes', [ExpedienteController::class, 'index'])
        ->name('expedientes.index');

    Route::get('/expedientes/{expediente}', [WorkstationController::class, 'detalle'])
        ->name('expedientes.show');

    Route::get('/reportes', [ReporteController::class, 'index'])
        ->name('reportes.index');
});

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
use App\Http\Controllers\Financiero\FinancieroDashboardController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\VerificacionDocumentoController;
use App\Http\Controllers\WorkstationController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\ValidateDocumentoSignature;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user instanceof Usuario) {
        return redirect($user->homeUrl());
    }

    return redirect()->route('login');
})->name('home');

Route::get('/login', function () {
    return view('auth.login');
})->middleware('guest')->name('login');

// Verificación pública de las constancias impresas: la URL viaja firmada
// dentro del QR y solo expone datos de identificación del documento.
Route::get('/verificar/documento/{nured}/{tipo}', VerificacionDocumentoController::class)
    ->whereIn('tipo', ['boleta', 'ficha'])
    ->middleware([ValidateDocumentoSignature::class, 'throttle:30,1'])
    ->name('documentos.verificar');

// Workstation (SPA stateful): protegida por sesión del guard `web`.
// Cada ruta valida la autorización por rol mediante Policy.
Route::middleware('auth')->group(function () {
    Route::get('/expedientes', [WorkstationController::class, 'bandejaOperador'])->name('expedientes.bandeja');
    // Alias usado por el breadcrumb y por enlaces genéricos del layout.
    Route::get('/expedientes/bandeja', [WorkstationController::class, 'bandejaOperador'])->name('expedientes.index');
    Route::get('/bandeja/sorteo', [WorkstationController::class, 'bandejaSorteo'])->name('expedientes.bandeja-sorteo');
    Route::get('/expedientes/nuevo', [WorkstationController::class, 'apertura'])->name('expedientes.apertura');
    Route::get('/ventanilla/aperturas', [WorkstationController::class, 'historialAperturas'])->name('ventanilla.aperturas');
    Route::get('/ventanilla/aperturas/{expediente}', [WorkstationController::class, 'detalleApertura'])->name('ventanilla.aperturas.detalle');
    Route::get('/operativo/historial', [WorkstationController::class, 'historialOperativo'])->name('operativo.historial');
    Route::get('/operativo/historial/{expediente}', [WorkstationController::class, 'detalleHistorialOperativo'])->name('operativo.historial.detalle');
    Route::get('/unidad/bandeja', [WorkstationController::class, 'bandejaUnidad'])->name('unidad.bandeja');
    Route::get('/unidad/bandeja/{expediente}', [WorkstationController::class, 'detalleUnidad'])->name('unidad.bandeja.detalle');
    Route::get('/expedientes/{expediente}', [WorkstationController::class, 'detalle'])->name('expedientes.detalle');
    // Alias usado por el breadcrumb para el detalle de un expediente.
    Route::get('/expedientes/{expediente}/detalle', [WorkstationController::class, 'detalle'])->name('expedientes.show');
    Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
});

/*
|--------------------------------------------------------------------------
| ENCARGADA
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->prefix('encargada')
    ->name('encargada.')
    ->group(function () {
        Route::get('/dashboard', [EncargadaDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/bandeja-supervision', [EncargadaBandejaController::class, 'index'])
            ->name('bandeja-supervision');
        Route::get('/historial', [EncargadaHistorialController::class, 'index'])
            ->name('historial');
        Route::get('/historial/{expediente}', [EncargadaHistorialController::class, 'show'])
            ->name('historial.detalle');
    });

Route::middleware('auth')
    ->prefix('financiero')
    ->name('financiero.')
    ->group(function () {
        Route::get('/dashboard', [FinancieroDashboardController::class, 'index'])
            ->name('dashboard');
    });

// Ruta de compatibilidad hacia atrás, sin prefijo.
Route::middleware('auth')->group(function () {
    Route::get('/dashboard-financiero', [FinancieroDashboardController::class, 'index']);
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

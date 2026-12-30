<?php

/**
 * Panel del Administrador — API admin (módulo reglamentos/parametrización ampliado).
 * Nota: originalmente propiedad de BRAYAN (COORDINACION B2.1); intervenido por instrucción explícita del usuario.
 */

use App\Http\Controllers\Administrador\AdminCatalogoActuadosController;
use App\Http\Controllers\Administrador\AdminCatalogoEstadosController;
use App\Http\Controllers\Administrador\AdminCatalogoSubtiposPlazoController;
use App\Http\Controllers\Administrador\AdminCatalogoTiposPlazoController;
use App\Http\Controllers\Administrador\AdminDashboardController;
use App\Http\Controllers\Administrador\AdminFeriadosController;
use App\Http\Controllers\Administrador\AdminMonitoreoController;
use App\Http\Controllers\Administrador\AdminParametrosPlazoController;
use App\Http\Controllers\Administrador\AdminReglamentosController;
use App\Http\Controllers\Administrador\AdminRequisitosController;
use App\Http\Controllers\Administrador\AdminUsuariosController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Usuarios operativos (bandejas) y su inactivación
Route::get('/usuarios', [UsuarioController::class, 'indexOperativos']);
Route::post('/usuarios/{usuario}/inactivar', [UsuarioController::class, 'inactivar']);

// Dashboard del panel admin
Route::get('/admin/dashboard', [AdminDashboardController::class, 'index']);

// Gestión de usuarios (RF Administrador)
Route::get('/admin/usuarios', [AdminUsuariosController::class, 'index']);
Route::post('/admin/usuarios', [AdminUsuariosController::class, 'store']);
Route::put('/admin/usuarios/{usuario}', [AdminUsuariosController::class, 'update']);
Route::post('/admin/usuarios/{usuario}/activar', [AdminUsuariosController::class, 'activar']);
Route::post('/admin/usuarios/{usuario}/inactivar', [UsuarioController::class, 'inactivar']);

// Gestión de feriados
Route::get('/admin/feriados', [AdminFeriadosController::class, 'index']);
Route::post('/admin/feriados', [AdminFeriadosController::class, 'store']);
Route::put('/admin/feriados/{feriado}', [AdminFeriadosController::class, 'update']);
Route::delete('/admin/feriados/{feriado}', [AdminFeriadosController::class, 'destroy']);

// Catálogo de requisitos de admisibilidad
Route::get('/admin/requisitos', [AdminRequisitosController::class, 'index']);
Route::post('/admin/requisitos', [AdminRequisitosController::class, 'store']);
Route::put('/admin/requisitos/{requisito}', [AdminRequisitosController::class, 'update']);
Route::delete('/admin/requisitos/{requisito}', [AdminRequisitosController::class, 'destroy']);

// Catálogo de tipos de actuado (parametrizable)
Route::get('/admin/catalogo-actuados', [AdminCatalogoActuadosController::class, 'index']);
Route::post('/admin/catalogo-actuados', [AdminCatalogoActuadosController::class, 'store']);
Route::put('/admin/catalogo-actuados/{catalogoActuado}', [AdminCatalogoActuadosController::class, 'update']);
Route::delete('/admin/catalogo-actuados/{catalogoActuado}', [AdminCatalogoActuadosController::class, 'destroy']);

// Reglamentos (versionado, publicación, vigencia, documento normativo)
Route::get('/admin/reglamentos', [AdminReglamentosController::class, 'index']);
Route::post('/admin/reglamentos', [AdminReglamentosController::class, 'store']);
Route::get('/admin/reglamentos/{reglamento}', [AdminReglamentosController::class, 'show']);
Route::put('/admin/reglamentos/{reglamento}', [AdminReglamentosController::class, 'update']);
Route::post('/admin/reglamentos/{reglamento}/publicar', [AdminReglamentosController::class, 'publicar']);
Route::post('/admin/reglamentos/{reglamento}/historico', [AdminReglamentosController::class, 'marcarHistorico']);
Route::post('/admin/reglamentos/{reglamento}/vigente', [AdminReglamentosController::class, 'marcarVigente']);
Route::post('/admin/reglamentos/{reglamento}/nueva-version', [AdminReglamentosController::class, 'nuevaVersion']);
Route::post('/admin/reglamentos/{reglamento}/documento', [AdminReglamentosController::class, 'subirDocumento']);
Route::get('/admin/reglamentos/{reglamento}/documento', [AdminReglamentosController::class, 'descargarDocumento']);

// Catálogo de estados
Route::get('/admin/catalogo-estados', [AdminCatalogoEstadosController::class, 'index']);
Route::post('/admin/catalogo-estados', [AdminCatalogoEstadosController::class, 'store']);
Route::put('/admin/catalogo-estados/{catalogoEstado}', [AdminCatalogoEstadosController::class, 'update']);
Route::delete('/admin/catalogo-estados/{catalogoEstado}', [AdminCatalogoEstadosController::class, 'destroy']);

// Catálogo de tipos de plazo
Route::get('/admin/catalogo-tipos-plazo', [AdminCatalogoTiposPlazoController::class, 'index']);
Route::post('/admin/catalogo-tipos-plazo', [AdminCatalogoTiposPlazoController::class, 'store']);
Route::put('/admin/catalogo-tipos-plazo/{catalogoTipoPlazo}', [AdminCatalogoTiposPlazoController::class, 'update']);
Route::delete('/admin/catalogo-tipos-plazo/{catalogoTipoPlazo}', [AdminCatalogoTiposPlazoController::class, 'destroy']);

Route::get('/admin/catalogo-subtipos-plazo', [AdminCatalogoSubtiposPlazoController::class, 'index']);
Route::post('/admin/catalogo-subtipos-plazo', [AdminCatalogoSubtiposPlazoController::class, 'store']);
Route::put('/admin/catalogo-subtipos-plazo/{catalogoSubtipoPlazo}', [AdminCatalogoSubtiposPlazoController::class, 'update']);
Route::delete('/admin/catalogo-subtipos-plazo/{catalogoSubtipoPlazo}', [AdminCatalogoSubtiposPlazoController::class, 'destroy']);

// Parámetros de plazo
Route::get('/admin/parametros-plazo', [AdminParametrosPlazoController::class, 'index']);
Route::post('/admin/parametros-plazo', [AdminParametrosPlazoController::class, 'store']);
Route::put('/admin/parametros-plazo/{parametroPlazo}', [AdminParametrosPlazoController::class, 'update']);
Route::delete('/admin/parametros-plazo/{parametroPlazo}', [AdminParametrosPlazoController::class, 'destroy']);

// Monitoreo administrativo
Route::get('/admin/monitoreo', [AdminMonitoreoController::class, 'index']);

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TrabajoController;
use App\Http\Controllers\AplicacionController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\CandidatoController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\ValoracionController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ChatController;


// Rutas Públicas de Autenticación
// Route to proxy storage files
Route::get('/storage/{path}', [StorageController::class, 'download'])->where('path', '.*')->name('storage.file');

Route::post('/register', [AuthController::class, 'store']);
Route::post('/login', [AuthController::class, 'authenticate'])->middleware('throttle:login');

Route::get('/login', function () {
    return response()->json(['message' => 'Unauthorized. Please login.'], 401);
})->name('login');

Route::get('/trabajos', [TrabajoController::class, 'index']);
Route::get('/categorias', [\App\Http\Controllers\CategoriaController::class, 'index']);
Route::get('/ubicaciones', [TrabajoController::class, 'locations']);
Route::get('/trabajos/mejores-valorados', [TrabajoController::class, 'topRated']);
Route::get('/trabajos/{trabajo}/valoraciones', [TrabajoController::class, 'getReviews']);
Route::get('/trabajos/{trabajo}', [TrabajoController::class, 'show']);
Route::get('/usuarios/{usuario}', [UsuarioController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return new \App\Http\Resources\UsuarioResource(
            $request->user()->load(['candidato', 'empresa', 'empleado'])
        );
    });

    Route::middleware('role:empresa,empleado,administrador')->group(function () {
        Route::post('/trabajos', [TrabajoController::class, 'store']);
        Route::put('/trabajos/{trabajo}', [TrabajoController::class, 'update']);
        Route::delete('/trabajos/{trabajo}', [TrabajoController::class, 'destroy']);
    });

    Route::get('/aplicaciones', [AplicacionController::class, 'index']);
    Route::get('/aplicaciones/{aplicacion}', [AplicacionController::class, 'show']);
    Route::post('/aplicaciones', [AplicacionController::class, 'store'])->middleware('role:candidato,administrador');
    Route::put('/aplicaciones/{aplicacion}', [AplicacionController::class, 'update'])->middleware('role:empresa,empleado,administrador');
    Route::delete('/aplicaciones/{aplicacion}', [AplicacionController::class, 'destroy']);

    Route::get('/empresas/destacadas', [EmpresaController::class, 'destacadas'])->withoutMiddleware('auth:sanctum');
    Route::post('/empresas/{empresa}/creditos', [EmpresaController::class, 'addCredits'])->middleware('role:administrador');
    Route::apiResource('empresas', EmpresaController::class);

    Route::apiResource('candidatos', CandidatoController::class)->except(['destroy']);

    Route::apiResource('documentos', DocumentoController::class)->only(['store', 'show']);
    Route::apiResource('valoraciones', ValoracionController::class)->only(['index', 'store', 'destroy'])->parameters(['valoraciones' => 'valoracion']);
    Route::apiResource('empleados', EmpleadoController::class)->except(['store']);

    Route::apiResource('usuarios', UsuarioController::class)->except(['store', 'destroy', 'index', 'show']);

    Route::middleware('role:administrador')->group(function () {
        Route::get('/usuarios', [UsuarioController::class, 'index']);
        Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy']);
    });

    Route::get('/gastos/stats', [App\Http\Controllers\GastoController::class, 'stats'])->middleware('role:administrador,empresa');
    Route::get('/gastos', [App\Http\Controllers\GastoController::class, 'index'])->middleware('role:administrador,empresa');
    Route::middleware('role:administrador')->group(function () {
        Route::post('/gastos', [App\Http\Controllers\GastoController::class, 'store']);
        Route::put('/gastos/{gasto}', [App\Http\Controllers\GastoController::class, 'update']);
        Route::delete('/gastos/{gasto}', [App\Http\Controllers\GastoController::class, 'destroy']);
    });

    Route::get('/favoritos', [App\Http\Controllers\FavoritoController::class, 'index']);
    Route::post('/favoritos/toggle', [App\Http\Controllers\FavoritoController::class, 'toggle']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Chat
    Route::get('/chat', [ChatController::class, 'index']);
    Route::get('/chat/unread-count', [ChatController::class, 'unreadCount']);
    Route::get('/chat/{id}', [ChatController::class, 'show']);
    Route::post('/chat', [ChatController::class, 'store']);
});

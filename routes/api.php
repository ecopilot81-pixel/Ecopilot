<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaGlobalController;
use App\Http\Controllers\CategoriaTiendaController;
use App\Http\Controllers\ContenidoEducativoController;
use App\Http\Controllers\ConsultasController;
use App\Http\Controllers\EstadoArboleController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HistorialChatController;
use App\Http\Controllers\InventarioUsuarioController;
use App\Http\Controllers\MaterialPorPuntoController;
use App\Http\Controllers\NoticiaController;
use App\Http\Controllers\PaseTemporadaController;
use App\Http\Controllers\PerfileController;
use App\Http\Controllers\ProgresoPaseController;
use App\Http\Controllers\PuntoRecolecioneController;
use App\Http\Controllers\RankingSemanaleController;
use App\Http\Controllers\RecompensaReclamadaController;
use App\Http\Controllers\RegistroReciclajeController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TiendaItemController;
use App\Http\Controllers\TipoMaterialeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebAuthController;
use App\Http\Controllers\ZonaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Expone los datos privados de la cuenta solo a solicitudes con token Bearer.
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', function (Request $request) {
        return $request->user()->only([
            'id',
            'name',
            'email',
            'rol_id',
            'puntos_totales',
            'estado_usuario',
        ]);
    });
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/my-profile', [WebAuthController::class, 'currentProfile']);
    Route::put('/my-profile', [WebAuthController::class, 'updateCurrentProfile']);
    // Exige sesión, contraseña y limita intentos al eliminar la cuenta autenticada.
    Route::post('/my-profile/delete', [WebAuthController::class, 'deleteCurrentAccount'])
        ->middleware('throttle:5,1');
    Route::get('/my-collection', [WebAuthController::class, 'currentCollection']);
    Route::get('/my-chat-history', [HistorialChatController::class, 'index']);
    Route::post('/my-chat-history', [HistorialChatController::class, 'store']);
    Route::post('/mobile/noticias', [NoticiaController::class, 'store']);
    // Completa el CRUD móvil de noticias con las validaciones administrativas del controlador.
    Route::put('/mobile/noticias/{id}', [NoticiaController::class, 'updateFromMobile']);
    Route::delete('/mobile/noticias/{id}', [NoticiaController::class, 'destroyFromMobile']);
});

// RUTA TIPO-MATERIAL
Route::apiResource('tipos-materiales', TipoMaterialeController::class);
// RUTA CATEGORIA-GLOBAL
Route::apiResource('categorias-globales', CategoriaGlobalController::class);
// RUTA CATEGORIA-TIENDA
Route::apiResource('categorias-tienda', CategoriaTiendaController::class);
// RUTA ZONA
Route::apiResource('zonas', ZonaController::class);
// RUTA ROLES
Route::apiResource('roles', RoleController::class);
// RUTA CATEGORIA-EDUCATIVO
Route::apiResource('contenidos', ContenidoEducativoController::class);
// RUTA ESTADO-ARBOLES
Route::apiResource('arboles', EstadoArboleController::class);
// RUTA DE FEEDBACK
Route::apiResource('reseñas', FeedbackController::class);
// RUTA HISTORIA-CHATS
Route::apiResource('chats', HistorialChatController::class)->middleware('auth:sanctum');
// RUTA INVENTARIO-USURAIO TABLA PIVOTE
Route::apiResource('inventarios', InventarioUsuarioController::class);
// RUTA MATERIAL-POR-PUNTOS TABLA PIVOTE
Route::apiResource('materiales', MaterialPorPuntoController::class);
// RUTA NOTICIAS
Route::apiResource('noticias', NoticiaController::class)->only(['index', 'show']);
// Protege cambios de noticias con sesión web y validación CSRF.
Route::middleware(['web', 'auth'])->group(function () {
    Route::apiResource('noticias', NoticiaController::class)
        ->only(['store', 'update', 'destroy']);
});
// RUTA PASE-TEMPORADA
Route::apiResource('pases', PaseTemporadaController::class);
// RUTA PERFILES
Route::apiResource('perfiles', PerfileController::class);
// RUTA PASE-PROGRESO
Route::apiResource('progresos', ProgresoPaseController::class);
// RUTA PUNTO-RECOLECION
Route::apiResource('puntos', PuntoRecolecioneController::class)->only(['index', 'show']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/puntos', [PuntoRecolecioneController::class, 'store']);
    Route::put('/puntos/{punto}', [PuntoRecolecioneController::class, 'update']);
    Route::patch('/puntos/{punto}', [PuntoRecolecioneController::class, 'update']);
    Route::delete('/puntos/{punto}', [PuntoRecolecioneController::class, 'destroy']);
});
// RUTA RANKING-SEMANAL
Route::apiResource('rankings', RankingSemanaleController::class);
// RUTA RECOMPENSA-RECLAMADA
Route::apiResource('recompensas', RecompensaReclamadaController::class);
// RUTA REGISTRO-RECICLAJE
Route::apiResource('registros', RegistroReciclajeController::class);
// RUTA TIENDA-ITEM
Route::apiResource('items', TiendaItemController::class);
// RUTA USUARIO
Route::apiResource('usuarios', UserController::class);
// RUTAS DE AUTENTICACION
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('consultas/noticias', [ConsultasController::class, 'noticiasConCategoriaYAutor']);
Route::get('consultas/puntos-zona', [ConsultasController::class, 'puntosConZona']);
Route::get('consultas/reciclajes', [ConsultasController::class, 'reciclajesConUsuarioYMaterial']);
Route::get('consultas/rankings', [ConsultasController::class, 'rankingsOrdenados']);
Route::get('consultas/usuarios-rol-zona', [ConsultasController::class, 'usuariosConRolYZona']);
Route::get('consultas/usuarios-conteo-reciclajes', [ConsultasController::class, 'usuariosConConteoReciclajes']);
Route::get('consultas/materiales-conteo-reciclajes', [ConsultasController::class, 'materialesConConteoReciclajes']);
Route::get('consultas/categorias-conteos', [ConsultasController::class, 'categoriasConConteos']);
Route::get('consultas/inventarios', [ConsultasController::class, 'inventariosDetallados']);
Route::get('consultas/feedbacks-visibles', [ConsultasController::class, 'feedbacksVisibles']);
Route::get('consultas/usuarios-perfil-zona', [ConsultasController::class, 'usuariosConPerfilYZona']);
Route::get('consultas/usuarios-noticias-categorias', [ConsultasController::class, 'usuariosConNoticiasYCategoria']);
Route::get('consultas/usuarios-recompensas-pases', [ConsultasController::class, 'usuariosConRecompensasYPase']);
Route::get('consultas/usuarios-reciclajes-materiales', [ConsultasController::class, 'usuariosConReciclajesYMaterial']);
Route::get('consultas/roles-usuarios', [ConsultasController::class, 'rolesConUsuarios']);
Route::get('consultas/categorias-tienda-items', [ConsultasController::class, 'categoriasTiendaConItems']);
Route::get('consultas/arboles-usuarios', [ConsultasController::class, 'arbolesConUsuarios']);
Route::get('consultas/progresos-usuarios', [ConsultasController::class, 'progresosConUsuarios']);
Route::get('consultas/feedbacks-puntuacion-alta', [ConsultasController::class, 'feedbacksConPuntuacionAlta']);
Route::get('consultas/chats-usuarios', [ConsultasController::class, 'chatsConUsuarios']);





Route::get('consultas/usuarios-activos-perfil-zona', [ConsultasController::class, 'usuariosActivosConPerfilYZona']);
Route::get('consultas/usuarios-sin-onboarding', [ConsultasController::class, 'usuariosSinCompletarOnboarding']);
Route::get('consultas/zonas-usuarios-puntos', [ConsultasController::class, 'zonasConUsuariosYPuntos']);
Route::get('consultas/puntos-materiales-disponibles', [ConsultasController::class, 'puntosConMaterialesDisponibles']);
Route::get('consultas/puntos-conteo-reciclajes', [ConsultasController::class, 'puntosConConteoDeReciclajes']);
Route::get('consultas/materiales-puntos-disponibles', [ConsultasController::class, 'materialesConPuntosDisponibles']);
Route::get('consultas/reciclajes-punto-zona', [ConsultasController::class, 'reciclajesConPuntoYZona']);
Route::get('consultas/reciclajes-pendientes', [ConsultasController::class, 'reciclajesPendientesDeRevision']);
Route::get('consultas/reciclajes-por-puntos', [ConsultasController::class, 'reciclajesOrdenadosPorPuntosGanados']);
Route::get('consultas/usuarios-por-puntos-totales', [ConsultasController::class, 'usuariosOrdenadosPorPuntosTotales']);


Route::get('consultas/usuarios-suma-puntos-reciclaje', [ConsultasController::class, 'usuariosConSumaPuntosDeReciclaje']);
Route::get('consultas/materiales-por-valor-puntos', [ConsultasController::class, 'materialesOrdenadosPorValorDePuntos']);
Route::get('consultas/categorias-contenido-autores', [ConsultasController::class, 'categoriasConContenidoYAutores']);
Route::get('consultas/noticias-recientes', [ConsultasController::class, 'noticiasMasRecientes']);
Route::get('consultas/contenidos-por-formato', [ConsultasController::class, 'contenidosOrdenadosPorFormato']);
Route::get('consultas/items-por-costo', [ConsultasController::class, 'itemsTiendaOrdenadosPorCosto']);
Route::get('consultas/items-pases-temporada', [ConsultasController::class, 'itemsTiendaConPasesTemporada']);
Route::get('consultas/pases-recompensas-usuarios', [ConsultasController::class, 'pasesConRecompensasYUsuarios']);
Route::get('consultas/progresos-premium', [ConsultasController::class, 'progresosPremiumConUsuarios']);
Route::get('consultas/arboles-por-nivel', [ConsultasController::class, 'arbolesOrdenadosPorNivel']);

<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IngresoController;
use App\Http\Controllers\SoporteController;
use App\Http\Controllers\UsuariosController;
use App\Http\Controllers\AmbientesController;
use App\Http\Controllers\InventarioController;
use App\Http\Middleware\VerificarSesionn;
use App\Models\InventarioModel;

// Rutas Publicas//
//Route::post('/registro',[IngresoController::class,'registrar_usuario'])->name('registrar_usuario');//

// El login lo sirve Java (Spring Boot). La ruta / de Laravel redirige a la
// raíz del dominio principal (puerto 80), donde Apache desvía la petición a
// Java (puerto 8080). Se usa away() con la URL absoluta del login de Java.
Route::get('/', function () {
    
    return redirect()->away('http://localhost:8080/');
})->name('login');

/* Rutas Antiguas de login
Route::post('/inicio_sesion', [IngresoController::class, 'iniciar_sesion'])->name('iniciar_sesion');

Route::post('/inicio_sesion/rol', [IngresoController::class, 'seleccionar_rol'])->name('seleccionar_rol');

*/

Route::post('/cerrar-sesion', [IngresoController::class, 'cerrar_sesion'])->name('cerrar_sesion');



// ---------------------------------------------------------------------------
// Puente de sesión Java -> Laravel (comunicación controlador a controlador).
// Java valida las credenciales y luego llama a este endpoint para que Laravel
// cree SU PROPIA sesión (sin que Java tenga que cifrar cookies).
// Solo acepta llamadas internas que traigan el token compartido QRDI_BRIDGE_TOKEN.
// ---------------------------------------------------------------------------
Route::post('/_puente/sesion', [IngresoController::class, 'puenteCrearSesion'])->name('puente_sesion');
Route::post('/_puente/cerrar', [IngresoController::class, 'puenteCerrarSesion'])->name('puente_cerrar');

    // Soporte
Route::post('/crear_soporte', [SoporteController::class, 'soporte_usuario'])->middleware('throttle:10,1')->name('soporte_ambiente'); //solo recibe 10 soliitudes por minuto

Route::get('/soporte', function () {
    return view('soporte');
})->name('soporte');

Route::post('/soporte', function () {
    return view('soporte');
})->middleware(VerificarSesionn::class)->name('soporte.enviar');

    // Preguntas frecuentes
Route::get('/preguntas', function () {
    return view('preguntas');
})->name('preguntas');

Route::get('/error404', function () {
    return response()->view('errors.404', [], 404);
});

// Verificasion de Inicio de Sesion//
Route::middleware([VerificarSesionn::class])->group(function () {

    //Verificar permisos Instructor//
    Route::get('/instructor', function () {
        return view('dashboard_instructor');
    })->middleware('permiso:instructor.panel')->name('instructor');
    
    Route::middleware('permiso:ambientes.escanear')->group(function () {

        Route::get('/ambiente', function () {
            return view('ambiente');
        })->name('ambiente');

        Route::get('/ambiente/consultar-qr', [AmbientesController::class, 'consultar_ambiente_qr_java'])
            ->name('consultar_ambiente_qr');

        Route::post('/ambiente/asignar', [AmbientesController::class, 'asignar_ambiente_java'])
            ->name('asignar_ambiente');

        // Pestaña "Mi ambiente": consulta la asignación activa y permite terminar la clase.
        Route::get('/ambiente/mi-asignacion', [AmbientesController::class, 'mi_asignacion_java'])
            ->name('mi_asignacion');

        Route::post('/ambiente/terminar', [AmbientesController::class, 'terminar_asignacion_java'])
            ->name('terminar_asignacion');
    });

    //Ambientes asignados (Recepción y Administrador): visto bueno de las entregas//
    Route::middleware('permiso:ambientes.asignados')->group(function () {

        Route::get('/ambientes_asignados', function () {
            return view('ambientes_asignados');
        })->name('ambientes_asignados');

        Route::get('/ambientes_asignados/consultar', [AmbientesController::class, 'consultar_asignaciones_java'])
            ->name('consultar_asignaciones');

        Route::post('/ambientes_asignados/aceptar', [AmbientesController::class, 'aceptar_entrega_java'])
            ->name('aceptar_entrega');

        // Historial de asignaciones aceptadas con filtro por ambiente e instructor.
        Route::get('/ambientes_asignados/aceptadas', [AmbientesController::class, 'consultar_aceptadas_java'])
            ->name('consultar_aceptadas');
    });

    //Verificar permisos Roles Administrativos//
    Route::get('/admin_dashboard', function () {
        return view('dashboard_admin');
    })->middleware('permiso:panel.ver');

    Route::get('/consulta-tablas', function () {
        $javaServiceBaseUrl = config('services.qrdi.java_url');

        if (!$javaServiceBaseUrl) {
            $currentHost = request()->getHost();
            $javaServiceBaseUrl = 'http://' . $currentHost . ':8080';
        }

        $consultTablesPath = '/consultaTablas';
        $consultTablesUrl = rtrim($javaServiceBaseUrl, '/') . $consultTablesPath;

        return redirect()->away($consultTablesUrl);
    })->middleware('permiso:consulta.tablas')->name('consulta_tablas');

    Route::get('/inventario', function () {
        $javaServiceBaseUrl = config('services.qrdi.java_url');

        if (!$javaServiceBaseUrl) {
            $currentHost = request()->getHost();
            $javaServiceBaseUrl = 'http://' . $currentHost . ':8080';
        }

        $inventoryUrl = rtrim($javaServiceBaseUrl, '/') . '/inventario';

        return redirect()->away($inventoryUrl);
    })->middleware('permiso:inventario.ver')->name('inventario');

    Route::post('/inventario/registrar', [InventarioController::class, 'registrar_inventario'])
        ->middleware('permiso:inventario.modificar')
        ->name('registrar_inventario');

    //Ambientes//

    

    Route::middleware('permiso:ambientes.ver')->group(function () {

        Route::get('/ambientes', function (InventarioModel $inventarioModel) {
            // El catálogo se agrupa por tipo aquí para que la vista solo pinte el HTML.
            $productos = $inventarioModel->consultar_productos();
            $productosPorTipo = collect($productos)->groupBy(fn ($producto) => $producto['Product_Type'] ?: 'Sin clasificar');

            return view('ambientes_admin', ['productosPorTipo' => $productosPorTipo]);
        });

        Route::get('/ambientes/consultar', [AmbientesController::class, 'consultar_ambientes'])->name('consultar_ambientes');
    });

    Route::post('/ambientes_registrar', [AmbientesController::class, 'registrar_ambiente'])->middleware('permiso:ambientes.crear')->name('registrar_ambiente');
    
    Route::post('/ambientes/editar', [AmbientesController::class, 'editar_ambiente'])->middleware('permiso:ambientes.editar')->name('editar_ambiente');
    
    Route::post('/ambientes/eliminar', [AmbientesController::class, 'eliminar_ambiente'])->middleware('permiso:ambientes.eliminar')->name('eliminar_ambiente');

    //Usuarios//
    Route::middleware('permiso:usuarios.ver')->group(function () {

        Route::get('/usuarios', function () { 
            return view('usuarios'); 
        });

        Route::get('/usuarios/consultar', [UsuariosController::class, 'consultar_usuarios'])->name('consultar_usuarios');

        Route::get('/usuarios/consulta_general_usuarios', [UsuariosController::class, 'consulta_general_usuarios'])->name('consulta_general_usuarios');
    });

    Route::get('/usuarios/editar/{id}', [UsuariosController::class, 'consultar_usuario_editar'])->middleware('permiso:usuarios.editar')->name('consultar_usuario_editar');
    
    Route::post('/registrar_usuarios', [UsuariosController::class, 'registrar_usuarios'])->middleware('permiso:usuarios.crear')->name('registrar_usuarios');
    
    Route::post('/editar_usuarios', [UsuariosController::class, 'editar_usuarios'])->middleware('permiso:usuarios.editar')->name('editar_usuarios');
    
    Route::post('/eliminar_usuarios', [UsuariosController::class, 'eliminar_usuarios'])->middleware('permiso:usuarios.eliminar')->name('eliminar_usuarios');

    //Soportes//
    Route::middleware('permiso:soportes.gestionar')->group(function () {

        Route::get('/soportes', [SoporteController::class, 'consultar_soportes'])->name('consultar_soportes');

        Route::post('/soportes/{id}/estado', [SoporteController::class, 'actualizar_estado'])->name('soportes.actualizar_estado');

        Route::delete('/soportes/{id}', [SoporteController::class, 'eliminar'])->name('soportes.eliminar');

        Route::get('/respuesta_soporte', [SoporteController::class, 'consultar_respuestas_soporte'])->name('respuesta.soporte');
    });    
});






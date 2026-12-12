<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\IngresoModel;


class IngresoController extends Controller{

    public function registrar_usuario(Request $datos_usuario){
    
        $registro = new IngresoModel($datos_usuario);

        $resultado = $registro->registrar_usuario();
        $success = $resultado === 'Usuario registrado correctamente';

        return response()->json([
            'success' => $success,
            'message' => $resultado,
            'redirect' => null
        ], $success ? 200 : 422);
    }

    // -----------------------------------------------------------------------
    // Login antiguo en PHP (ya no se usa). El login lo hace Java (Spring Boot)
    // y la sesión de Laravel se crea con puenteCrearSesion().
    // Rutas asociadas comentadas en routes/web.php.
    // -----------------------------------------------------------------------
    /* public function iniciar_sesion(Request $datos_usuario){

        $ingreso = new IngresoModel($datos_usuario);
        $resultado = $ingreso->iniciar_sesion();
        $success = is_array($resultado);

        if (!$success) {
            return response()->json([
                'success' => false,
                'message' => $resultado,
                'role' => null,
            ], 401);
        }

        $roles = $resultado['roles'];

        if (count($roles) === 1) {
            session(['user_id' => (int) $resultado['User_ID']]);
            session(['user_role' => (int) $roles[0]['Rol_ID']]);
            session()->forget('pending_user_id');
            session()->save();

            return response()->json([
                'success' => true,
                'message' => 'Inicio de sesión exitoso',
                'requiresRoleSelection' => false,
                'role' => (int) $roles[0]['Rol_ID'],
            ]);
        }

        session(['pending_user_id' => (int) $resultado['User_ID']]);
        session()->save();

        return response()->json([
            'success' => true,
            'message' => 'Seleccione el rol con el que desea ingresar',
            'requiresRoleSelection' => true,
            'roles' => $roles,
            'role' => null,
        ]);
    }

    public function seleccionar_rol(Request $request)
    {
        $request->validate([
            'rol_id' => ['required', 'integer'],
        ]);

        $userId = $request->session()->get('pending_user_id');

        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'La sesión de selección de rol expiró. Inicie sesión nuevamente.',
                'role' => null,
            ], 401);
        }

        $ingreso = new IngresoModel($request);
        $resultado = $ingreso->seleccionar_rol((int) $userId, (int) $request->input('rol_id'));
        $success = is_array($resultado);

        if ($success) {
            session(['user_id' => (int) $userId]);
            session(['user_role' => (int) $resultado['Rol_ID']]);
            session()->forget('pending_user_id');
            session()->save();
        }

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Inicio de sesión exitoso' : $resultado,
            'role' => $success ? (int) $resultado['Rol_ID'] : null,
        ], $success ? 200 : 401);
    }*/

    public function cerrar_sesion(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // -----------------------------------------------------------------------
    // Puente de sesión Java -> Laravel (controlador a controlador)
    // -----------------------------------------------------------------------

    /**
     * Java ya validó las credenciales. Este endpoint crea la sesión de Laravel
     * para ese usuario y devuelve la cookie de sesión para que Java la
     * reenvíe al navegador. Solo responde a llamadas internas con el token.
     */
    public function puenteCrearSesion(Request $request)
    {
        if (!$this->tokenValido($request)) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        $request->validate([
            'user_id' => ['required', 'integer'],
            'rol_id' => ['required', 'integer'],
        ]);

        // Crear la sesión de Laravel igual que lo hacía el antiguo iniciar_sesion()
        session(['user_id' => (int) $request->input('user_id')]);
        session(['user_role' => (int) $request->input('rol_id')]);
        session()->save();

        // Devolver la cookie de sesión para que Java la reenvíe al navegador
        $cookie = cookie(
            config('session.cookie'),
            session()->getId(),
            config('session.lifetime'),
            config('session.path'),
            config('session.domain'),
            config('session.secure'),
            config('session.http_only')
        );

        return response()->json(['success' => true])->withCookie($cookie);
    }

    /** Cierra la sesión de Laravel asociada a la cookie que envía Java. */
    public function puenteCerrarSesion(Request $request)
    {
        if (!$this->tokenValido($request)) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['success' => true]);
    }

    /** Verifica el token compartido que solo Java conoce. */
    private function tokenValido(Request $request): bool
    {
        $token = env('QRDI_BRIDGE_TOKEN');
        return $token && hash_equals($token, (string) $request->header('X-QRDI-TOKEN'));
    }

}

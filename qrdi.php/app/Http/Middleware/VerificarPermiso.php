<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerificarPermiso
{
    /**Restriccion Para verificar permisos */
    public function handle(Request $request, Closure $next, string $permiso)
    {
        // Obtener los roles permitidos para el permiso especificado desde la configuración
        $rolesPermitidos = config('permisos')[$permiso] ?? [];
        
        // Verificar si el permiso existe en la configuración y si el rol del usuario actual tiene el permiso requerido
        if (!array_key_exists($permiso, config('permisos')) && config('app.debug')) {
            throw new \InvalidArgumentException("El permiso '{$permiso}' no existe en config/permisos.php");
        }

        // Verificar si el rol del usuario actual tiene el permiso requerido
        if (!in_array((int) session('user_role'), $rolesPermitidos, true)) {

            // Si la solicitud espera una respuesta JSON o no es una solicitud GET, devolver un error 403 en formato JSON
            if ($request->expectsJson() || !$request->isMethod('get')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tiene permiso para realizar esta acción.',
                ], 403);
            }

            // Si la solicitud es una solicitud GET, redirigir a la página de error 403
            abort(403);
        }

        // Continuar con la solicitud si el usuario tiene el permiso requerido
        return $next($request);
    }
}
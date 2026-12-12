<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerificarSesionn
{
    /**Restriccion Para iniciar sesión */
    public function handle(Request $request, Closure $next)
    {
        // Verificar si la sesión del usuario está activa
        if (!session()->has('user_id')) {

            // Redirigir al usuario a la página de inicio de sesión si no tiene una sesión activa
            return redirect('/')->with('error', 'Debe iniciar sesión para acceder a esta página.');
        }

        return $next($request);
    }
}
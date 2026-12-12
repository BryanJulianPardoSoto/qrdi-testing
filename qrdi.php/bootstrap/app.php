<?php

use App\Support\RegistroErrores;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permiso' => \App\Http\Middleware\VerificarPermiso::class,
        ]);

        $middleware->encryptCookies(except: ['JSESSIONID']);

        // El puente de sesión Java -> Laravel es una llamada servidor-a-servidor
        // protegida por su propio token (QRDI_BRIDGE_TOKEN), no por CSRF.
        $middleware->validateCsrfTokens(except: [
            '_puente/sesion',
            '_puente/cerrar',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Límite de solicitudes (throttle) en las peticiones JSON.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Ha enviado demasiadas solicitudes. Intente nuevamente en un minuto.',
            ], 429);
        });

        // Cualquier error interno de una petición JSON (SQL u otro) se registra en
        // storage/logs/errores.log y el navegador solo recibe un mensaje genérico con el código.
        // Los errores HTTP y de validación siguen su respuesta normal.
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->expectsJson() || $e instanceof HttpExceptionInterface
                || $e instanceof ValidationException || $e instanceof AuthenticationException) {
                return null;
            }

            $mensaje = RegistroErrores::mensajeUsuario(
                $request->method().' /'.ltrim($request->path(), '/'), $e);

            return response()->json(['success' => false, 'message' => $mensaje], 500);
        });
    })->create();

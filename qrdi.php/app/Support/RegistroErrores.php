<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Registro técnico de errores para desarrolladores.
 *
 * Los modelos y controladores NO deben devolver $e->getMessage() al navegador:
 * llaman a registrar(), que guarda el detalle completo (mensaje SQL, SQLSTATE,
 * traza, ruta) en storage/logs/errores.log (JSON por línea) y devuelve un mensaje
 * genérico con un código. El desarrollador busca ese código en la vista
 * /logerrores de Spring Boot, que lee este archivo junto con el de Java.
 */
class RegistroErrores
{
    private const MAX_TRAZA = 6000;

    /**
     * Guarda el error y devuelve solo el código corto.
     */
    public static function registrar(string $origen, Throwable $error): string
    {
        $id = strtoupper(Str::random(8));

        $codigo = null;
        if ($error instanceof QueryException) {
            $codigo = $error->errorInfo[0] ?? null;
        } elseif ($error->getCode()) {
            $codigo = (string) $error->getCode();
        }

        $solicitud = app()->runningInConsole() ? null : request();
        $traza = $error->getTraceAsString();

        $entrada = [
            'id' => $id,
            'fecha' => now()->toIso8601String(),
            'sistema' => 'laravel',
            'origen' => $origen,
            'metodo' => $solicitud?->method(),
            'ruta' => $solicitud ? '/'.ltrim($solicitud->path(), '/') : null,
            'tipo' => get_class($error),
            'codigo' => $codigo,
            'mensaje' => $error->getMessage(),
            'traza' => strlen($traza) > self::MAX_TRAZA ? substr($traza, 0, self::MAX_TRAZA)."\n..." : $traza,
        ];

        try {
            $archivo = storage_path('logs/errores.log');
            $linea = json_encode($entrada, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            file_put_contents($archivo, $linea.PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (Throwable $e) {
            Log::warning('No se pudo escribir en storage/logs/errores.log', ['error' => $e->getMessage()]);
        }

        Log::error("[{$id}] Error en {$origen}", ['exception' => $error]);

        return $id;
    }

    /**
     * Registra el error y devuelve el texto genérico que se muestra al usuario.
     */
    public static function mensajeUsuario(
        string $origen,
        Throwable $error,
        string $mensaje = 'No fue posible completar la operación. Inténtelo más tarde.'
    ): string {
        return $mensaje.' Código de error: '.self::registrar($origen, $error);
    }
}

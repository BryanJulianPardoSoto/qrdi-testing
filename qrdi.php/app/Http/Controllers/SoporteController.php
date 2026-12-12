<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\SoporteModel;
// Validacion de datos y generar reporte cuando se cumplan las condiciones

class SoporteController extends Controller
{
    public function soporte_usuario(Request $observaciones_usuario){

        $datos = $observaciones_usuario->validate([
            'nombre' => ['required', 'string'],
            'email' => ['required', 'email'],
            'celular' => ['required', 'string'],
            'observaciones' => ['required', 'string'],
        ]);
        $datos['user_id'] = $observaciones_usuario->session()->get('user_id');

        $soporte = new SoporteModel($datos);
        $resultado = $soporte->soporte_usuario();

        return response()->json([
            'success' => $resultado === 'Reporte Registrado exitosamente',
            'message' => $resultado
        ]);

    }
 // Se consulta los reportes de soporte y se muestran en la vista de soporte_admin

    public function consultar_soportes()
    {
        $resultado = (new SoporteModel())->consultar_soportes();

        if (is_string($resultado)) {
            abort(500, $resultado);
        }

        return view('soportes_admin', ['soportes' => $resultado]);
    }

    public function consultar_respuestas_soporte()
    {
        $resultado = (new SoporteModel())->consultar_respuestas_soporte();

        if (is_string($resultado)) {
            abort(500, $resultado);
        }

        return view('respuesta_soporte', ['soportes' => $resultado]);
    }
// Se actualiza el estado del reporte de soporte y se guarda la solucion si es necesario
    public function actualizar_estado(Request $request, int $id)
    {
        $datos = $request->validate([
            'solution' => ['nullable', 'string', 'max:2000'],
        ]);

        $userId = $request->session()->get('user_id');
        $resolvedBy = $userId
            ? DB::table('USERS')->where('User_ID', $userId)->value('User_Name')
            : null;

        if (!$resolvedBy) {
            return response()->json(['message' => 'No se pudo identificar al usuario que resuelve la solicitud.'], 401);
        }

        $actualizado = (new SoporteModel())->resolver_solicitud(
            $id,
            $datos['solution'] ?? null,
            $resolvedBy
        );

        if (!$actualizado) {
            return response()->json(['message' => 'La solicitud no existe o no tuvo cambios.'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Solicitud resuelta exitosamente.']);
    }
// Se elimina un reporte de soporte por su ID

    public function eliminar(int $id)
    {
        $eliminado = (new SoporteModel())->eliminar($id);

        if (!$eliminado) {
            return response()->json(['message' => 'El reporte no existe.'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reporte eliminado exitosamente.',
        ]);
    }
}
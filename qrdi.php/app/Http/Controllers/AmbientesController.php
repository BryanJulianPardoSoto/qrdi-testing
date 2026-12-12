<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AmbientesModel;
use App\Support\RegistroErrores;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class AmbientesController extends Controller
{
    public function registrar_ambiente(Request $datos_ambiente)
    {
        $datos = $datos_ambiente->validate([
            'numero_ambiente' => ['required', 'integer', 'min:1', 'unique:CLASSROOMS,Classroom_Number'],
            'capacidad' => ['required', 'integer', 'min:1'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        $resultado = (new AmbientesModel($datos))->registrar_ambiente();
        $success = is_array($resultado);
        

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Ambiente agregado exitosamente' : $resultado,
            'ambiente' => $success ? $resultado : null,
        ], $success ? 200 : 500);
    }

    public function consultar_ambientes()
    {
        $resultado = (new AmbientesModel())->consultar_ambientes();
        $success = is_array($resultado);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Ambientes consultados correctamente' : $resultado,
            'ambientes' => $success ? $resultado : [],
        ], $success ? 200 : 500);
    }

    public function consultar_ambiente_qr(Request $request)
    {
        $datos = $request->validate([
            'qr' => ['required', 'string', 'max:255'],
        ]);

        $resultado = (new AmbientesModel($datos))->consultar_ambiente_qr();
        if ($resultado === null) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró un ambiente para el código QR leído.',
                'ambiente' => null,
            ], 404);
        }

        $success = is_array($resultado);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Ambiente consultado correctamente' : $resultado,
            'ambiente' => $success ? $resultado : null,
        ], $success ? 200 : 500);
    }

    public function consultar_ambiente_qr_java(Request $request)
    {
        $datos = $request->validate([
            'qr' => ['required', 'string', 'max:255'],
        ]);

        return $this->solicitarAmbienteJava($request, '/ambiente/consultar-qr', $datos, 'get');
    }

    // ---------------------------------------------------------------------
    // Asignación de ambientes. Laravel solo valida los datos y reenvía a Java,
    // que es quien llama a los procedimientos ASIGNACION_* (AsignarAmbienteModel.java).
    // ---------------------------------------------------------------------

    // Instructor: confirma en Java la asignación del ambiente escaneado.
    // Se envía el código QR leído (no el ID) para que Java ubique el ambiente.
    public function asignar_ambiente_java(Request $request)
    {
        $datos = $request->validate([
            'qr' => ['required', 'string', 'max:255'],
        ]);

        return $this->solicitarAmbienteJava($request, '/ambiente/asignar', $datos, 'post');
    }

    // Instructor: consulta el ambiente que tiene sin entregar (pestaña "Mi ambiente").
    public function mi_asignacion_java(Request $request)
    {
        return $this->solicitarAmbienteJava($request, '/ambiente/mi-asignacion', [], 'get');
    }

    // Instructor: termina la clase y entrega el ambiente con una observación opcional.
    public function terminar_asignacion_java(Request $request)
    {
        $datos = $request->validate([
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->solicitarAmbienteJava($request, '/ambiente/terminar', $datos, 'post');
    }

    // Recepción: lista los ambientes en clase y las entregas pendientes de visto bueno.
    public function consultar_asignaciones_java(Request $request)
    {
        return $this->solicitarAmbienteJava($request, '/ambiente/asignaciones', [], 'get');
    }

    // Recepción: historial de asignaciones aceptadas, filtrado por ambiente y nombre del instructor.
    public function consultar_aceptadas_java(Request $request)
    {
        $datos = $request->validate([
            'ambiente'   => ['nullable', 'integer', 'min:1'],
            'instructor' => ['nullable', 'string', 'max:255'],
        ]);

        // Solo se reenvían los filtros con valor; Java trata los ausentes como "sin filtro".
        return $this->solicitarAmbienteJava($request, '/ambiente/asignaciones/aceptadas', array_filter($datos), 'get');
    }

    // Recepción: da el visto bueno a la entrega y el ambiente queda libre.
    public function aceptar_entrega_java(Request $request)
    {
        $datos = $request->validate([
            'assignmentId' => ['required', 'integer', 'min:1'],
        ]);

        return $this->solicitarAmbienteJava($request, '/ambiente/asignaciones/aceptar', $datos, 'post');
    }

    // Reenvía la sesión y la solicitud al servicio Java.
    private function solicitarAmbienteJava(Request $request, string $ruta, array $datos, string $metodo)
    {
        $sessionId = $request->cookie('JSESSIONID');
        if (!is_string($sessionId) || !preg_match('/\A[a-zA-Z0-9._-]+\z/', $sessionId)) {
            return response()->json([
                'success' => false,
                'message' => 'Su sesión expiró. Inicie sesión nuevamente.',
            ], 401);
        }

        $javaUrl = config('services.qrdi.java_url') ?: 'http://127.0.0.1:8080';

        try {
            $solicitud = Http::acceptJson()
                ->withHeaders(['Cookie' => 'JSESSIONID='.$sessionId])
                ->withoutRedirecting()
                ->timeout(10);
            $url = rtrim($javaUrl, '/').$ruta;
            $respuesta = $metodo === 'post'
                ? $solicitud->asForm()->post($url, $datos)
                : $solicitud->get($url, $datos);
        } catch (ConnectionException $e) {
            return response()->json([
                'success' => false,
                'message' => RegistroErrores::mensajeUsuario(
                    __METHOD__, $e, 'No fue posible conectar con el servicio de ambientes.'),
            ], 502);
        }

        if ($respuesta->redirect() || !is_array($respuesta->json())) {
            $error = new \RuntimeException('Respuesta no válida del servicio Java: HTTP '.$respuesta->status());

            return response()->json([
                'success' => false,
                'message' => RegistroErrores::mensajeUsuario(__METHOD__, $error),
            ], 502);
        }

        return response($respuesta->body(), $respuesta->status())
            ->header('Content-Type', 'application/json');
    }

    public function editar_ambiente(Request $datos_ambiente)
    {
        $datos = $datos_ambiente->validate([
            'id_ambiente' => ['required', 'integer', 'exists:CLASSROOMS,Classroom_ID'],
            'numero_ambiente' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('CLASSROOMS', 'Classroom_Number')->ignore($datos_ambiente->input('id_ambiente'), 'Classroom_ID'),
            ],
            'capacidad' => ['required', 'integer', 'min:1'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        $resultado = (new AmbientesModel($datos))->editar_ambiente();
        $success = $resultado === true;

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Ambiente editado correctamente' : $resultado,
        ], $success ? 200 : 500);
    }

    public function eliminar_ambiente(Request $datos_ambiente)
    {
        $datos = $datos_ambiente->validate([
            'id_ambiente' => ['required', 'integer', Rule::exists('CLASSROOMS', 'Classroom_ID')->where('STATE', true)],
        ]);

        $resultado = (new AmbientesModel($datos))->eliminar_ambiente();
        $success = $resultado === true;

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Ambiente eliminado correctamente' : 'No fue posible eliminar el ambiente.',
        ], $success ? 200 : 500);
    }
}

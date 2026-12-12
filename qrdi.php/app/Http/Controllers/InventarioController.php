<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\InventarioModel;

class InventarioController extends Controller
{
    private $inventarioModel;

    public function __construct(InventarioModel $inventarioModel)
    {
        $this->inventarioModel = $inventarioModel;
    }

    public function registrar_inventario(Request $datos_inventario)
    {
        $catalogo = $this->inventarioModel->consultar_productos();

        $datos = $datos_inventario->validate([
            'ambiente_id' => [
                'required',
                'integer',
                Rule::exists('CLASSROOMS', 'Classroom_ID')->where(fn ($consulta) => $consulta->where('STATE', true)),
            ],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.product_id' => ['required', 'integer', Rule::in(array_column($catalogo, 'Product_ID')), 'distinct:strict'],
            'productos.*.quantity' => ['required', 'integer', 'min:1', 'max:' . InventarioModel::CANTIDAD_MAXIMA],
            'productos.*.product_state' => ['required', 'in:Buen estado,Mal estado'],
            'productos.*.product_description' => ['nullable', 'string', 'max:1000'],
        ]);

        // El usuario creador sale de la sesión, no del formulario
        $datos['user_id'] = session('user_id');
        $datos['catalogo'] = $catalogo;

        $resultado = (new InventarioModel($datos))->registrar_inventario();
        $success = $resultado === true;

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Inventario registrado correctamente' : $resultado,
        ], $success ? 200 : 422);
    }
}
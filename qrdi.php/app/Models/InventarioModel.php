<?php

namespace App\Models;

use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventarioModel extends Model
{
    public const CANTIDAD_MAXIMA = 50;

    private $userId;
    private $ambienteId;
    private $productos;
    private $catalogo;

    public function __construct($datos_usuario = [])
    {
        $this->userId = $datos_usuario['user_id'] ?? null;
        $this->ambienteId = $datos_usuario['ambiente_id'] ?? null;
        $this->productos = $datos_usuario['productos'] ?? [];
        $this->catalogo = $datos_usuario['catalogo'] ?? null;
    }

    // Consulta el catálogo central para que la interfaz y el registro usen los mismos productos.
    public function consultar_productos(): array
    {
        return array_map(fn ($producto) => [
            'Product_ID' => (int) $producto->Product_ID,
            'Product_Name' => $producto->Product_Name,
            'Product_Type' => $producto->Product_Type,
            'Pair_Group' => $producto->Pair_Group,
        ], DB::select('CALL PRODUCTS_CONSULTAR()'));
    }

    // Valida las reglas de inventario y registra cada producto dentro de una transaccion.
    public function registrar_inventario()
    {
        try {
            return DB::transaction(function () {
                if (!is_array($this->productos) || count($this->productos) < 1) {
                    return 'Seleccione al menos un producto.';
                }

                $catalogo = $this->catalogo ?? $this->consultar_productos();
                $productosPorId = [];
                foreach ($catalogo as $productoCatalogo) {
                    $productosPorId[(int) $productoCatalogo['Product_ID']] = $productoCatalogo;
                }

                $idsEnviados = [];
                $cantidadesPorGrupo = [];
                foreach ($this->productos as $producto) {
                    $productId = is_array($producto) ? ($producto['product_id'] ?? null) : null;
                    $cantidad = is_array($producto) ? ($producto['quantity'] ?? null) : null;
                    $estado = is_array($producto) ? ($producto['product_state'] ?? null) : null;
                    $descripcion = is_array($producto) ? ($producto['product_description'] ?? null) : null;

                    if ((!is_int($productId) && !(is_string($productId) && ctype_digit($productId)))
                        || !isset($productosPorId[(int) $productId])) {
                        return 'El producto seleccionado no existe en el catálogo.';
                    }

                    $productId = (int) $productId;
                    if (isset($idsEnviados[$productId])) {
                        return 'No puede seleccionar el mismo producto más de una vez.';
                    }
                    $idsEnviados[$productId] = true;

                    if (!is_int($cantidad) && !(is_string($cantidad) && ctype_digit($cantidad))) {
                        return 'La cantidad debe ser un número entero.';
                    }

                    $cantidad = (int) $cantidad;
                    if ($cantidad < 1 || $cantidad > self::CANTIDAD_MAXIMA) {
                        return 'La cantidad debe estar entre 1 y 50.';
                    }

                    if (!in_array($estado, ['Buen estado', 'Mal estado'], true)) {
                        return 'Seleccione un estado válido para cada producto.';
                    }

                    if ($descripcion !== null && (!is_string($descripcion) || mb_strlen($descripcion) > 1000)) {
                        return 'La descripción de cada producto debe tener máximo 1000 caracteres.';
                    }

                    $grupoPareja = $productosPorId[$productId]['Pair_Group'] ?? null;
                    if (is_string($grupoPareja) && trim($grupoPareja) !== '') {
                        $cantidadesPorGrupo[$grupoPareja][] = $cantidad;
                    }
                }

                foreach ($cantidadesPorGrupo as $cantidades) {
                    if (count($cantidades) > 1 && count(array_unique($cantidades)) !== 1) {
                        return 'Los productos de la misma pareja deben tener la misma cantidad.';
                    }
                }

                foreach ($this->productos as $producto) {
                    // El orden de los parametros corresponde al de INVENTORY_REGISTRAR.
                    DB::statement('CALL INVENTORY_REGISTRAR(?,?,?,?,?,?)', [
                        $this->userId,
                        $this->ambienteId,
                        (int) $producto['product_id'],
                        (int) $producto['quantity'],
                        trim((string) ($producto['product_description'] ?? '')) === ''
                            ? null
                            : $producto['product_description'],
                        $producto['product_state'],
                    ]);
                }

                return true;
            });
        } catch (QueryException $e) {
            Log::error('No fue posible registrar el inventario.', [
                'error' => $e->getMessage(),
            ]);

            if (($e->errorInfo[0] ?? null) === '45000' && !empty($e->errorInfo[2])) {
                return $e->errorInfo[2];
            }

            throw $e;
        }
    }
}
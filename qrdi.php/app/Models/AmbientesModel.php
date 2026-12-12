<?php

namespace App\Models;

use App\Support\RegistroErrores;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AmbientesModel extends Model
{
    private $id;
    private $numeroAmbiente;
    private $capacidad;
    private $estadoAmbiente;
    private $observaciones;
    private $codigoQr;

    public function __construct($datos_usuario = []){

        $this->id = $datos_usuario['id'] ?? $datos_usuario['id_ambiente'] ?? null;
        $this->numeroAmbiente = $datos_usuario['numero_ambiente'] ?? null;
        $this->capacidad = $datos_usuario['capacidad'] ?? null;
        $this->observaciones = $datos_usuario['observaciones'] ?? null;
        $this->codigoQr = $datos_usuario['qr'] ?? $datos_usuario['codigo_qr'] ?? null;
    }

    public function registrar_ambiente()
    {
        try {
            return DB::transaction(function () {
                $qrValue = sprintf(
                    'QRDI|AMBIENTE|%s|%s',
                    $this->numeroAmbiente,
                    Str::uuid()->toString()
                );
                $qrName = 'Ambiente ' . $this->numeroAmbiente;
                $qrId = DB::table('QRCODE')->insertGetId([
                    'qr' => $qrValue,
                    'qr_name' => $qrName,
                ]);

                $classroomId = DB::table('CLASSROOMS')->insertGetId([
                    'Classroom_Number' => $this->numeroAmbiente,
                    'Capacity_Number' => $this->capacidad,
                    'STATE' => true,
                    'qr_id' => $qrId,
                    'Classroom_Obs' => $this->observaciones,
                ]);

                return [
                    'id' => $classroomId,
                    'numero_ambiente' => $this->numeroAmbiente,
                    'capacidad' => $this->capacidad,
                    'estado_ambiente' => 1,
                    'observaciones' => $this->observaciones,
                    'qr' => [
                        'id' => $qrId,
                        'value' => $qrValue,
                        'name' => $qrName,
                    ],
                ];
            });
        } catch (Exception $e) {
            if ($e instanceof \Illuminate\Database\QueryException && $e->errorInfo[0] === '23000') {
                return "El número de ambiente {$this->numeroAmbiente} ya se encuentra registrado.";
            }
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function consultar_ambientes()
    {
        try {
            return DB::table('CLASSROOMS as C')
                ->join('QRCODE as Q', 'Q.qr_id', '=', 'C.qr_id')
                ->select([
                    'C.Classroom_ID as id',
                    'C.Classroom_Number as numero_ambiente',
                    'C.Capacity_Number as capacidad',
                    'C.State as estado_ambiente',
                    'C.Classroom_Obs as observaciones',
                    'Q.qr_id as qr_id',
                    'Q.qr as qr_value',
                    'Q.qr_name as qr_name',
                ])
                ->where('C.STATE', true)
                ->orderBy('C.Classroom_Number')
                ->get()
                ->map(fn ($ambiente) => [
                    'id' => $ambiente->id,
                    'numero_ambiente' => $ambiente->numero_ambiente,
                    'capacidad' => $ambiente->capacidad,
                    'estado_ambiente' => (int) $ambiente->estado_ambiente,
                    'observaciones' => $ambiente->observaciones,
                    'qr' => [
                        'id' => $ambiente->qr_id,
                        'value' => $ambiente->qr_value,
                        'name' => $ambiente->qr_name,
                    ],
                ])
                ->all();
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function consultar_ambiente_qr()
    {
        try {
            $ambiente = DB::table('CLASSROOMS as C')
                ->join('QRCODE as Q', 'Q.qr_id', '=', 'C.qr_id')
                ->select([
                    'C.Classroom_ID as id',
                    'C.Classroom_Number as numero_ambiente',
                    'C.Capacity_Number as capacidad',
                    'C.State as estado_ambiente',
                    'C.Classroom_Obs as observaciones',
                    'Q.qr_id as qr_id',
                    'Q.qr as qr_value',
                    'Q.qr_name as qr_name',
                ])

                ->where('Q.qr',$this->codigoQr)
                ->where('C.STATE', true)
                ->first();

            if (!$ambiente) {
                return null;
            }

            return [
                'id' => $ambiente->id,
                'numero_ambiente' => $ambiente->numero_ambiente,
                'capacidad' => $ambiente->capacidad,
                'estado_ambiente' => $ambiente->estado_ambiente,
                'observaciones' => $ambiente->observaciones,
                'qr' => [
                    'id' => $ambiente->qr_id,
                    'value' => $ambiente->qr_value,
                    'name' => $ambiente->qr_name,
                ],
            ];

        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function editar_ambiente()
    {
        try {
            $actualizado = DB::table('CLASSROOMS')
                ->where('Classroom_ID', $this->id)
                ->update([
                    'Classroom_Number' => $this->numeroAmbiente,
                    'Capacity_Number' => $this->capacidad,
                    'Classroom_Obs' => $this->observaciones,
                ]);

            return $actualizado !== false;
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function eliminar_ambiente()
    {
        try {
            return DB::table('CLASSROOMS')
                    ->where('Classroom_ID', $this->id)
                    ->update(['STATE' => false]) > 0;
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

}

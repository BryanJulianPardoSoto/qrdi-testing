<?php

namespace App\Models;

use App\Support\RegistroErrores;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SoporteModel extends Model
{
    private $name;
    private $phone;
    private $report;
    private $email;
    private $userId;

    public function __construct($datos_usuario = []){

        $this->name = $datos_usuario['nombre'] ?? null;
        $this->phone = $datos_usuario['celular'] ?? null;
        $this->report = $datos_usuario['observaciones'] ?? null;
        $this->email = $datos_usuario['email'] ?? null;
        $this->userId = $datos_usuario['user_id'] ?? null;
    }
// Se registra un reporte de soporte en la base de datos y se devuelve un mensaje de Exito o error
    public function soporte_usuario()
    {
        try {
            
            $resultado = DB::table('SUPPORT')->insert([

                'User_ID' => $this->userId,
                'User_Name' => $this->name,
                'User_Phone' => $this->phone,
                'User_Email' => $this->email,
                'User_Report' => $this->report,
                'Support_Status' => 'Pendiente',
                'solution' => null,
                'ESTATE' => true,
            ]);

            if ($resultado) {

                return 'Reporte Registrado exitosamente';
            }

            return 'No se pudo registrar el reporte. Intente nuevamente más tarde.';
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }
// Se consulta los reportes de soporte y se muestran en la vista de soporte_admin en orden del 1-6

    public function consultar_soportes()
    {
        try {

            return DB::table('SUPPORT')
                ->where('ESTATE', true)
                ->orderBy('Support_ID')
                ->get();

        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function consultar_respuestas_soporte()
    {
        try {
            return DB::table('SUPPORT as S')
                ->leftJoin('USERS as U', 'U.User_ID', '=', 'S.User_ID')
                ->select([
                    'S.Support_ID',
                    'S.User_ID',
                    'S.User_Name',
                    'S.User_Phone',
                    'S.User_Email',
                    'S.User_Report',
                    'S.solution',
                    'S.ESTATE',
                    'S.Support_Status',
                    'S.Resolved_By',
                    'S.Created_At',
                    'S.Resolved_At',
                    'U.User_Name as Requester_Name',
                    'U.Email_Address as Requester_Email',
                ])
                ->where('S.ESTATE', false)
                ->where('S.Support_Status', 'Resuelto')
                ->orderBy('Support_ID')
                ->get();

        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }
//Se actualiza el estado del reporte de soporte y se guarda el dictamen si es necesario

    public function resolver_solicitud(int $supportId, ?string $solution, string $resolvedBy): bool
    {
        return DB::table('SUPPORT')

            ->where('Support_ID', $supportId)
            ->where('ESTATE', true)
            ->update([
                'Support_Status' => 'Resuelto',
                'ESTATE' => false,
                'solution' => $solution,
                'Resolved_By' => $resolvedBy,
                'Resolved_At' => now(),
            ]) > 0;
    }

    public function eliminar(int $supportId): bool
    {
        return DB::table('SUPPORT')
            ->where('Support_ID', $supportId)
            ->where('ESTATE', true)
            ->update([
                'ESTATE' => false,
                'Support_Status' => 'Eliminado',
            ]) > 0;
    }

}

<?php

namespace App\Models;

use App\Support\RegistroErrores;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;


class IngresoModel extends Model{

    private $contraseña;
    private $email;
    
    public function __construct(Request $datos_usuario){

        $this->contraseña = $datos_usuario->contraseña ?? null;
        $this->email = $datos_usuario->correo ?? null;
    }
    
    // -----------------------------------------------------------------------
    // Login antiguo en PHP (ya no se usa). El login lo hace Java (Spring Boot).
    // -----------------------------------------------------------------------
    /* public function iniciar_sesion()
    {
        try {

            $validacion = DB::table('USERS')->get();
            
            if($validacion->isEmpty()){

                $userId = DB::table('USERS')
                ->insertGetId([
                    'User_Name' => 'Bryan Pardo',
                    'ID_Number' => '1016714311',
                    'Phone_Number' => '3028442637',
                    'Email_Address' => 'brayitanpardos2076@gmail.com',
                    'User_Password' => Hash::make('@Bryan2076'),
                    'User_Address' => 'Calle 71 U Sur',
                    'Profession' => 'Inge',
                    'User_Estate' => 1,
                ]);

                DB::table('USER_ROLES')->insert(['User_ID' => $userId, 'Rol_ID' => 1]);



            } else {

                $usuario = DB::table('USERS')
                ->select('User_ID', 'User_Password', 'User_Estate')
                ->where('Email_Address', $this->email)
                ->first();

                if ($usuario && Hash::check($this->contraseña, $usuario->User_Password)) {
                    if (!$usuario->User_Estate) {
                        return 'Su cuenta se encuentra inactiva. Contacte al administrador.';
                    }

                    $roles = DB::table('USER_ROLES as UR')
                        ->join('ROLES as R', 'UR.Rol_ID', '=', 'R.Rol_ID')
                        ->where('UR.User_ID', $usuario->User_ID)
                        ->select('R.Rol_ID', 'R.Rol_name')
                        ->orderBy('R.Rol_ID')
                        ->get()
                        ->map(fn ($rol) => (array) $rol)
                        ->all();

                    if (empty($roles)) {
                        return 'El usuario no tiene roles asignados. Contacte al administrador.';
                    }

                    return [
                        'User_ID' => $usuario->User_ID,
                        'roles' => $roles,
                    ];
                }

                return 'Contraseña o Correo incorrectos';

            }
                
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function seleccionar_rol(int $userId, int $rolId)
    {
        try {
            $rol = DB::table('USER_ROLES as UR')
                ->join('ROLES as R', 'UR.Rol_ID', '=', 'R.Rol_ID')
                ->where('UR.User_ID', $userId)
                ->where('UR.Rol_ID', $rolId)
                ->select('R.Rol_ID', 'R.Rol_name')
                ->first();

            if (!$rol) {
                return 'El rol seleccionado no está asignado a este usuario.';
            }

            return ['Rol_ID' => $rol->Rol_ID, 'Rol_name' => $rol->Rol_name];
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    } */

}

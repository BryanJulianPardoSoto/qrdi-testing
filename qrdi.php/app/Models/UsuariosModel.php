<?php

namespace App\Models;

use App\Support\RegistroErrores;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;


class UsuariosModel extends Model
{
    private $user_id;
    private $name;
    private $id_number;
    private $phone;
    private $email;
    private $password;
    private $roles;
    private $address;
    private $profession;
    private $userEstate;

    public function __construct($datos = null)
    {
        $datos = $datos ?? [];

        $this->user_id = $datos["id_usuario"] ?? null;
        $this->name = $datos["nombre"] ?? null;
        $this->id_number = $datos["cedula"] ?? null;
        $this->phone = $datos["celular"] ?? null;
        $this->email = $datos["email"] ?? null;
        $this->password = $datos["contraseña"] ?? null;
        $this->address = $datos["direccion"] ?? null;
        $this->profession = $datos["profesion"] ?? null;
        $this->userEstate = $datos["user_estate"] ?? true;

        $rolesInput = $datos["roles"] ?? $datos["rol"] ?? [];
        if (!is_array($rolesInput)) {
            $rolesInput = [$rolesInput];
        }
        $this->roles = array_values(array_unique(array_filter(array_map('intval', $rolesInput))));

    }

    

    // Reemplaza los roles asignados al usuario por los seleccionados en el formulario.
    private function sincronizar_roles(int $userId): void
    {
        DB::table('USER_ROLES')->where('User_ID', $userId)->delete();

        if (empty($this->roles)) {
            return;
        }

        DB::table('USER_ROLES')->insert(
            array_map(fn ($rolId) => ['User_ID' => $userId, 'Rol_ID' => $rolId], $this->roles)
        );
    }

    // Adjunta 'Rol_name' y 'Roles' (ids separados por coma) a cada usuario sin depender de GROUP_CONCAT.
    private function adjuntar_roles(array $usuarios): array
    {
        if (empty($usuarios)) {
            return $usuarios;
        }

        $userIds = array_column($usuarios, 'User_ID');

        $rolesPorUsuario = DB::table('USER_ROLES as UR')
            ->join('ROLES as R', 'UR.Rol_ID', '=', 'R.Rol_ID')
            ->whereIn('UR.User_ID', $userIds)
            ->orderBy('R.Rol_ID')
            ->get(['UR.User_ID', 'R.Rol_ID', 'R.Rol_name'])
            ->groupBy('User_ID');

        return array_map(function ($usuario) use ($rolesPorUsuario) {
            $roles = $rolesPorUsuario->get($usuario['User_ID'], collect());
            $usuario['Rol_name'] = $roles->pluck('Rol_name')->implode(', ');
            $usuario['Roles'] = $roles->pluck('Rol_ID')->implode(',');
            return $usuario;
        }, $usuarios);
    }

    public function registrar_usuarios()
    {
        try {
            return DB::transaction(function () {
                $userId = DB::table('USERS')
                    ->insertGetId([
                        'User_Name' => $this->name,
                        'ID_Number' => $this->id_number,
                        'Phone_Number' => $this->phone,
                        'Email_Address' => $this->email,
                        'User_Password' => Hash::make($this->password),
                        'User_Address' => $this->address,
                        'Profession' => $this->profession,
                        'User_Estate' => true,
                        'Created_At' => now(),
                        'Updated_At' => now(),
                    ]);

                $this->sincronizar_roles($userId);

                return true;
            });
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function eliminar_usuarios(){

        try {
            return DB::table('USERS')
            ->where ('User_ID', $this->user_id)
            ->where('User_Estate', true)
            ->update(['User_Estate' => false]);
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function editar_usuarios_consulta(){

        try {
            $usuarios = DB::table('USERS as U')
                ->select(['U.User_ID',
                        'U.User_Name',
                        'U.ID_Number',
                        'U.Phone_Number',
                        'U.Email_Address',
                        'U.User_Address',
                        'U.Profession',
                        'U.User_Estate',
                        'U.Created_At'])
                ->where('U.User_ID', $this->user_id)
                ->where('U.User_Estate', true)
                ->orderBy('U.User_ID')
                ->get()
                ->map(fn ($usuario) => (array) $usuario)
                ->all();

            return $this->adjuntar_roles($usuarios);
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function editar_usuario(){
        try {
            return DB::transaction(function () {
                $datosActualizar = [
                    'User_Name' => $this->name,
                    'ID_Number' => $this->id_number,
                    'Phone_Number' => $this->phone,
                    'Email_Address' => $this->email,
                    'User_Address' => $this->address,
                    'Profession' => $this->profession,
                    'User_Estate' => $this->userEstate,
                    'Updated_At' => now(),
                ];

                if ($this->password) {
                    $datosActualizar['User_Password'] = Hash::make($this->password);
                }

                $actualizado = DB::table('USERS')
                    ->where('User_ID', $this->user_id)
                    ->update($datosActualizar);

                $this->sincronizar_roles((int) $this->user_id);

                return $actualizado;
            });
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function consultar_usuarios(){

        try {
            $usuarios = DB::table('USERS as U')
                ->select([
                    'U.User_ID',
                    'U.User_Name',
                    'U.ID_Number',
                    'U.Phone_Number',
                    'U.Email_Address',
                    'U.User_Address',
                    'U.Profession',
                    'U.User_Estate',
                    'U.Created_At',
                ])
                ->where('U.User_Estate', true)
                ->orderBy('U.User_ID')
                ->get()
                ->map(fn ($usuario) => (array) $usuario)
                ->all();

            return $this->adjuntar_roles($usuarios);

        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

    public function consulta_general_usuarios(){

        try {
            $usuarios = DB::table('USERS as U')
                ->select([
                    'U.User_ID',
                    'U.User_Name',
                    'U.ID_Number',
                    'U.Phone_Number',
                    'U.Email_Address',
                    'U.User_Address',
                    'U.Profession',
                    'U.User_Estate',
                    'U.Created_At',
                    'U.Updated_At',
                ])
                ->where('U.User_Estate', true)
                ->orderBy('U.User_ID')
                ->get()
                ->map(fn ($usuario) => (array) $usuario)
                ->all();

            return $this->adjuntar_roles($usuarios);
        } catch (Exception $e) {
            return RegistroErrores::mensajeUsuario(__METHOD__, $e);
        }
    }

}


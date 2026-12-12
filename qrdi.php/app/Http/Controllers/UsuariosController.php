<?php

namespace App\Http\Controllers;

use App\Models\UsuariosModel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class UsuariosController extends Controller
{
    public function registrar_usuarios(Request $request){
        $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:200'],
            'direccion' => ['required', 'string', 'max:100'],
            'cedula' => ['required', 'digits_between:1,10', 'unique:USERS,ID_Number'],
            'celular' => ['required', 'digits_between:1,10'],
            'profesion' => ['required', 'string', 'min:5', 'max:200'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'exists:ROLES,Rol_ID'],
            'email' => ['required', 'email', 'max:100', 'unique:USERS,Email_Address'],
            'contraseña' => [
                'required',
                'string',
                'min:8',
                'max:255',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/\d/',
                'regex:/[^A-Za-z\d]/',
            ],
            'user_estate' => ['sometimes', 'boolean'],
        ], [
            'contraseña.regex' => 'La contraseña debe incluir mayúscula, minúscula, número y símbolo.',
            'contraseña.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'contraseña.max' => 'La contraseña no puede superar los 255 caracteres.',
            'contraseña.required' => 'La contraseña es obligatoria.',
        ]);

        $usuario = new UsuariosModel($request->all());
        $resultado = $usuario->registrar_usuarios();
        $success = $resultado === true;

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Usuario registrado correctamente' : $resultado,
        ], $success ? 200 : 500);
    }

    public function eliminar_usuarios(){
        request()->validate([
            'id_usuario' => ['required', 'integer', Rule::exists('USERS', 'User_ID')->where('User_Estate', true)],
        ]);

        $usuario = new UsuariosModel(request()->all());
        $resultado = $usuario->eliminar_usuarios();
        $success = !is_string($resultado) && $resultado !== false && $resultado !== 0;

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Usuario eliminado correctamente' : 'No fue posible eliminar el usuario.',
        ], $success ? 200 : 500);
    }

    public function editar_usuarios(){

        request()->validate([
            'id_usuario' => ['required', 'integer', Rule::exists('USERS', 'User_ID')->where('User_Estate', true)],
            'nombre' => ['required', 'string', 'min:2', 'max:200'],
            'direccion' => ['required', 'string', 'max:100'],
            'cedula' => ['required', 'digits_between:1,10', Rule::unique('USERS', 'ID_Number')->ignore(request('id_usuario'), 'User_ID')],
            'celular' => ['required', 'digits_between:1,10'],
            'profesion' => ['required', 'string', 'min:5', 'max:200'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer', 'exists:ROLES,Rol_ID'],
            'email' => ['required', 'email', 'max:100', Rule::unique('USERS', 'Email_Address')->ignore(request('id_usuario'), 'User_ID')],
        ]);

        $usuario = new UsuariosModel(request()->all());
        $resultado = $usuario->editar_usuario();
        $success = $resultado !== false && !is_string($resultado);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Usuario editado correctamente' : 'No fue posible editar el usuario.',
        ], $success ? 200 : 500);

    }

    public function consultar_usuario_editar($id){

        $resultado = (new UsuariosModel(['id_usuario' => $id]))->editar_usuarios_consulta();
        $success = is_array($resultado);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Usuario consultado correctamente' : $resultado,
            'usuarios' => $success ? $resultado : [],
        ], $success ? 200 : 500);
    }

    public function consultar_usuarios(){
        $resultado = (new UsuariosModel())->consultar_usuarios();
        $success = is_array($resultado);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Usuarios consultados correctamente' : $resultado,
            'usuarios' => $success ? $resultado : [],
        ], $success ? 200 : 500);
    }

    public function consulta_general_usuarios(){
        $resultado = (new UsuariosModel())->consulta_general_usuarios();
        $success = is_array($resultado);

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Usuarios consultados correctamente' : $resultado,
            'usuarios' => $success ? $resultado : [],
        ], $success ? 200 : 500);
    }
}

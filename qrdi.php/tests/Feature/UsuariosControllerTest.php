<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsuariosControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->withSession(['user_id' => 1, 'user_role' => 1]);

        DB::table('ROLES')->insert([
            ['Rol_ID' => 1, 'Rol_name' => 'Administrador'],
            ['Rol_ID' => 2, 'Rol_name' => 'Coordinación Admin'],
            ['Rol_ID' => 3, 'Rol_name' => 'Coordinador'],
            ['Rol_ID' => 4, 'Rol_name' => 'Recepción'],
            ['Rol_ID' => 5, 'Rol_name' => 'Instructor'],
        ]);
    }

    public function test_registrar_usuario_con_varios_roles(): void
    {
        $respuesta = $this->postJson('/registrar_usuarios', [
            'nombre' => 'Ana Pérez',
            'direccion' => 'Calle 1',
            'cedula' => '1234567890',
            'celular' => '3001234567',
            'profesion' => 'Ingeniera',
            'roles' => [1, 5],
            'email' => 'ana@correo.com',
            'contraseña' => 'Clave@123',
        ]);

        $respuesta->assertOk();
        $respuesta->assertJson(['success' => true]);

        $userId = DB::table('USERS')->where('Email_Address', 'ana@correo.com')->value('User_ID');
        $this->assertNotNull($userId);

        $rolesAsignados = DB::table('USER_ROLES')->where('User_ID', $userId)->pluck('Rol_ID')->sort()->values()->all();
        $this->assertSame([1, 5], $rolesAsignados);
    }

    public function test_registrar_usuario_sin_roles_falla_validacion(): void
    {
        $respuesta = $this->postJson('/registrar_usuarios', [
            'nombre' => 'Ana Pérez',
            'direccion' => 'Calle 1',
            'cedula' => '1234567890',
            'celular' => '3001234567',
            'profesion' => 'Ingeniera',
            'roles' => [],
            'email' => 'ana@correo.com',
            'contraseña' => 'Clave@123',
        ]);

        $respuesta->assertStatus(422);
        $respuesta->assertJsonValidationErrors('roles');
    }

    public function test_editar_usuario_reemplaza_los_roles_asignados(): void
    {
        $userId = DB::table('USERS')->insertGetId([
            'User_Name' => 'Carlos Ruiz',
            'ID_Number' => '999999999',
            'Phone_Number' => '3009999999',
            'Email_Address' => 'carlos@correo.com',
            'User_Password' => bcrypt('Clave@123'),
            'User_Estate' => true,
        ]);
        DB::table('USER_ROLES')->insert(['User_ID' => $userId, 'Rol_ID' => 5]);

        $respuesta = $this->postJson('/editar_usuarios', [
            'id_usuario' => $userId,
            'nombre' => 'Carlos Ruiz',
            'direccion' => 'Calle 2',
            'cedula' => '999999999',
            'celular' => '3009999999',
            'profesion' => 'Coordinador académico',
            'roles' => [2, 3],
            'email' => 'carlos@correo.com',
            'user_estate' => true,
        ]);

        $respuesta->assertOk();
        $respuesta->assertJson(['success' => true]);

        $rolesAsignados = DB::table('USER_ROLES')->where('User_ID', $userId)->pluck('Rol_ID')->sort()->values()->all();
        $this->assertSame([2, 3], $rolesAsignados);
    }

    public function test_consultar_usuario_editar_devuelve_los_roles_concatenados(): void
    {
        $userId = DB::table('USERS')->insertGetId([
            'User_Name' => 'Diana Gómez',
            'ID_Number' => '888888888',
            'Phone_Number' => '3008888888',
            'Email_Address' => 'diana@correo.com',
            'User_Password' => bcrypt('Clave@123'),
            'User_Estate' => true,
        ]);
        DB::table('USER_ROLES')->insert([
            ['User_ID' => $userId, 'Rol_ID' => 1],
            ['User_ID' => $userId, 'Rol_ID' => 4],
        ]);

        $respuesta = $this->getJson("/usuarios/editar/{$userId}");

        $respuesta->assertOk();
        $respuesta->assertJson(['success' => true]);
        $usuario = $respuesta->json('usuarios')[0];
        $this->assertSame('1,4', $usuario['Roles']);
        $this->assertSame('Administrador, Recepción', $usuario['Rol_name']);
    }
}

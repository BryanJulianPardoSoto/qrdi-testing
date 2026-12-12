<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IngresoControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Estas pruebas cubren el login antiguo en PHP (/inicio_sesion y
        // /inicio_sesion/rol), que ya no se usa: el login lo hace Java.
        $this->markTestSkipped('Login antiguo en PHP deshabilitado; el login lo hace Java (Spring Boot).');

        $this->withoutMiddleware(VerifyCsrfToken::class);

        DB::table('ROLES')->insert([
            ['Rol_ID' => 1, 'Rol_name' => 'Administrador'],
            ['Rol_ID' => 2, 'Rol_name' => 'Coordinación Admin'],
            ['Rol_ID' => 4, 'Rol_name' => 'Recepción'],
            ['Rol_ID' => 5, 'Rol_name' => 'Instructor'],
        ]);
    }

    public function test_sin_usuarios_registrados_se_crea_el_administrador_por_defecto_y_permite_iniciar_sesion(): void
    {
        $this->assertSame(0, DB::table('USERS')->count());

        // La primera petición solo siembra el usuario administrador por defecto.
        $primeraRespuesta = $this->postJson('/inicio_sesion', [
            'correo' => 'brayitanpardos2076@gmail.com',
            'contraseña' => '@Bryan2076',
        ]);
        $primeraRespuesta->assertStatus(401);

        $this->assertSame(1, DB::table('USERS')->count());
        $usuario = DB::table('USERS')->first();
        $this->assertSame('brayitanpardos2076@gmail.com', $usuario->Email_Address);
        $this->assertTrue(Hash::check('@Bryan2076', $usuario->User_Password));
        $this->assertTrue((bool) $usuario->User_Estate);

        $this->assertSame(1, DB::table('USER_ROLES')->where('User_ID', $usuario->User_ID)->count());
        $this->assertSame(1, DB::table('USER_ROLES')->where('User_ID', $usuario->User_ID)->value('Rol_ID'));

        // La segunda petición ya encuentra al administrador creado y permite ingresar.
        $segundaRespuesta = $this->postJson('/inicio_sesion', [
            'correo' => 'brayitanpardos2076@gmail.com',
            'contraseña' => '@Bryan2076',
        ]);

        $segundaRespuesta->assertOk();
        $segundaRespuesta->assertJson([
            'success' => true,
            'requiresRoleSelection' => false,
            'role' => 1,
        ]);
        $this->assertSame($usuario->User_ID, session('user_id'));
        $this->assertSame(1, session('user_role'));
    }

    public function test_iniciar_sesion_con_credenciales_invalidas_falla(): void
    {
        DB::table('USERS')->insert([
            'User_Name' => 'Usuario Prueba',
            'ID_Number' => '123456789',
            'Phone_Number' => '3000000000',
            'Email_Address' => 'usuario@correo.com',
            'User_Password' => Hash::make('Clave@123'),
            'User_Estate' => true,
        ]);
        $userId = DB::table('USERS')->where('Email_Address', 'usuario@correo.com')->value('User_ID');
        DB::table('USER_ROLES')->insert(['User_ID' => $userId, 'Rol_ID' => 5]);

        $respuesta = $this->postJson('/inicio_sesion', [
            'correo' => 'usuario@correo.com',
            'contraseña' => 'ClaveIncorrecta',
        ]);

        $respuesta->assertStatus(401);
        $respuesta->assertJson(['success' => false, 'role' => null]);
        $this->assertNull(session('user_id'));
    }

    public function test_usuario_con_un_solo_rol_ingresa_directamente(): void
    {
        DB::table('USERS')->insert([
            'User_Name' => 'Instructor Uno',
            'ID_Number' => '111111111',
            'Phone_Number' => '3000000001',
            'Email_Address' => 'instructor@correo.com',
            'User_Password' => Hash::make('Clave@123'),
            'User_Estate' => true,
        ]);
        $userId = DB::table('USERS')->where('Email_Address', 'instructor@correo.com')->value('User_ID');
        DB::table('USER_ROLES')->insert(['User_ID' => $userId, 'Rol_ID' => 5]);

        $respuesta = $this->postJson('/inicio_sesion', [
            'correo' => 'instructor@correo.com',
            'contraseña' => 'Clave@123',
        ]);

        $respuesta->assertOk();
        $respuesta->assertJson(['success' => true, 'requiresRoleSelection' => false, 'role' => 5]);
        $this->assertSame($userId, session('user_id'));
        $this->assertSame(5, session('user_role'));
    }

    public function test_usuario_con_varios_roles_debe_seleccionar_uno_antes_de_ingresar(): void
    {
        DB::table('USERS')->insert([
            'User_Name' => 'Multi Rol',
            'ID_Number' => '222222222',
            'Phone_Number' => '3000000002',
            'Email_Address' => 'multirol@correo.com',
            'User_Password' => Hash::make('Clave@123'),
            'User_Estate' => true,
        ]);
        $userId = DB::table('USERS')->where('Email_Address', 'multirol@correo.com')->value('User_ID');
        DB::table('USER_ROLES')->insert([
            ['User_ID' => $userId, 'Rol_ID' => 1],
            ['User_ID' => $userId, 'Rol_ID' => 5],
        ]);

        $respuesta = $this->postJson('/inicio_sesion', [
            'correo' => 'multirol@correo.com',
            'contraseña' => 'Clave@123',
        ]);

        $respuesta->assertOk();
        $respuesta->assertJson(['success' => true, 'requiresRoleSelection' => true, 'role' => null]);
        $respuesta->assertJsonCount(2, 'roles');
        $this->assertNull(session('user_id'));
        $this->assertSame($userId, session('pending_user_id'));

        // Selecciona un rol que no le pertenece al usuario: debe rechazarse.
        $rolInvalido = $this->postJson('/inicio_sesion/rol', ['rol_id' => 4]);
        $rolInvalido->assertStatus(401);
        $this->assertNull(session('user_id'));

        // Selecciona un rol válido: la sesión se completa.
        $rolValido = $this->postJson('/inicio_sesion/rol', ['rol_id' => 5]);
        $rolValido->assertOk();
        $rolValido->assertJson(['success' => true, 'role' => 5]);
        $this->assertSame($userId, session('user_id'));
        $this->assertSame(5, session('user_role'));
        $this->assertNull(session('pending_user_id'));
    }

    public function test_seleccionar_rol_sin_sesion_pendiente_falla(): void
    {
        $respuesta = $this->postJson('/inicio_sesion/rol', ['rol_id' => 1]);

        $respuesta->assertStatus(401);
        $respuesta->assertJson(['success' => false]);
    }

    public function test_cuenta_inactiva_no_puede_iniciar_sesion(): void
    {
        DB::table('USERS')->insert([
            'User_Name' => 'Inactivo',
            'ID_Number' => '333333333',
            'Phone_Number' => '3000000003',
            'Email_Address' => 'inactivo@correo.com',
            'User_Password' => Hash::make('Clave@123'),
            'User_Estate' => false,
        ]);
        $userId = DB::table('USERS')->where('Email_Address', 'inactivo@correo.com')->value('User_ID');
        DB::table('USER_ROLES')->insert(['User_ID' => $userId, 'Rol_ID' => 5]);

        $respuesta = $this->postJson('/inicio_sesion', [
            'correo' => 'inactivo@correo.com',
            'contraseña' => 'Clave@123',
        ]);

        $respuesta->assertStatus(401);
        $respuesta->assertJson(['success' => false]);
    }
}

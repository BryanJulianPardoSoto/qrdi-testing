<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\InventarioModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ViewsSmokeTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('rutasPublicasProvider')]
    public function test_las_vistas_principales_cargan_correctamente(string $ruta, ?int $rol = null): void
    {
        if ($rol !== null) {
            $this->withSession(['user_id' => 1, 'user_role' => $rol]);
        }

        if ($ruta === '/ambientes') {
            $this->mock(InventarioModel::class, function ($mock) {
                $mock->shouldReceive('consultar_productos')->once()->andReturn([]);
            });
        }

        $respuesta = $this->get($ruta);

        $respuesta->assertOk();
    }

    public static function rutasPublicasProvider(): array
    {
        return [
            'login' => ['/'],
            'soporte' => ['/soporte'],
            'preguntas' => ['/preguntas'],
            'ambiente' => ['/ambiente', 5],
            'instructor' => ['/instructor', 5],
            'admin_dashboard' => ['/admin_dashboard', 1],
            'ambientes' => ['/ambientes', 1],
            'usuarios' => ['/usuarios', 1],
        ];
    }

    public function test_rol_4_no_puede_eliminar_ambientes(): void
    {
        $this->withSession(['user_id' => 1, 'user_role' => 4])
            ->post('/ambientes/eliminar')
            ->assertForbidden();
    }

    public function test_rol_3_no_puede_eliminar_usuarios(): void
    {
        $this->withSession(['user_id' => 1, 'user_role' => 3])
            ->post('/eliminar_usuarios')
            ->assertForbidden();
    }

    public function test_rol_2_no_puede_ver_soportes(): void
    {
        $this->withSession(['user_id' => 1, 'user_role' => 2])
            ->get('/soportes')
            ->assertForbidden();
    }

    public function test_sin_sesion_redirige_al_inicio_de_sesion(): void
    {
        $this->get('/admin_dashboard')->assertRedirect('/');
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\InventarioModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InventarioRegistroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);

        if (!Schema::hasTable('CLASSROOMS')) {
            Schema::create('CLASSROOMS', function (Blueprint $table) {
                $table->bigIncrements('Classroom_ID');
                $table->integer('Classroom_Number');
                $table->boolean('STATE')->default(true);
            });
        }

        if (!Schema::hasTable('INVENTORIES')) {
            Schema::create('INVENTORIES', function (Blueprint $table) {
                $table->bigIncrements('Inventory_ID');
                $table->bigInteger('Classroom_ID');
                $table->bigInteger('Product_ID');
                $table->boolean('Is_Active')->default(true);
            });
        }

        if (Schema::hasTable('CLASSROOMS') && !DB::table('CLASSROOMS')->where('Classroom_ID', 1)->exists()) {
            DB::table('CLASSROOMS')->insert([
                'Classroom_ID' => 1,
                'Classroom_Number' => 1,
                'STATE' => true,
            ]);
        }
    }

    public function test_roles_3_y_4_no_pueden_registrar_inventario(): void
    {
        foreach ([3, 4] as $rol) {
            $this->withSession(['user_id' => 1, 'user_role' => $rol])
                ->postJson('/inventario/registrar', [
                    'ambiente_id' => 1,
                    'productos' => [],
                    'product_state' => 'Buen estado',
                ])
                ->assertForbidden();
        }
    }

    public function test_sin_sesion_redirige_al_inicio(): void
    {
        $this->post('/inventario/registrar', [])
            ->assertRedirect('/');
    }

    public function test_error_de_base_de_datos_responde_500(): void
    {
        $this->mockCatalogo();

        $this->withSession(['user_id' => 1, 'user_role' => 1])
            ->postJson('/inventario/registrar', [
                'ambiente_id' => 1,
                'productos' => [[
                    'product_id' => 3,
                    'quantity' => 1,
                    'product_state' => 'Buen estado',
                    'product_description' => '',
                ]],
            ])
            ->assertStatus(500);
    }

    #[DataProvider('datosInvalidosProvider')]
    public function test_registro_invalido_responde_422(array $datos): void
    {
        $this->mockCatalogo();

        $this->withSession(['user_id' => 1, 'user_role' => 1])
            ->postJson('/inventario/registrar', $datos)
            ->assertStatus(422);
    }

    private function mockCatalogo(): void
    {
        $catalogo = [
            [
                'Product_ID' => 1,
                'Product_Name' => 'Portátil',
                'Product_Type' => 'Tecnología',
                'Pair_Group' => 'portatil',
            ],
            [
                'Product_ID' => 2,
                'Product_Name' => 'Cargador de portátil',
                'Product_Type' => 'Tecnología',
                'Pair_Group' => 'portatil',
            ],
            [
                'Product_ID' => 3,
                'Product_Name' => 'Mesa',
                'Product_Type' => 'Mobiliario',
                'Pair_Group' => null,
            ],
        ];

        $this->mock(InventarioModel::class, function ($mock) use ($catalogo) {
            $mock->shouldReceive('consultar_productos')->once()->andReturn($catalogo);
        });
    }

    public static function datosInvalidosProvider(): array
    {
        return [
            'Pareja con cantidades distintas' => [[
                'ambiente_id' => 1,
                'productos' => [
                    ['product_id' => 1, 'quantity' => 1, 'product_state' => 'Buen estado'],
                    ['product_id' => 2, 'quantity' => 2, 'product_state' => 'Buen estado'],
                ],
            ]],
            'Cantidad 51' => [[
                'ambiente_id' => 1,
                'productos' => [['product_id' => 3, 'quantity' => 51, 'product_state' => 'Buen estado']],
            ]],
            'Descripcion de 1001 caracteres' => [[
                'ambiente_id' => 1,
                'productos' => [[
                    'product_id' => 3,
                    'quantity' => 1,
                    'product_state' => 'Buen estado',
                    'product_description' => str_repeat('a', 1001),
                ]],
            ]],
            'Estado invalido' => [[
                'ambiente_id' => 1,
                'productos' => [['product_id' => 3, 'quantity' => 1, 'product_state' => 'Desconocido']],
            ]],
            'Producto fuera del catálogo' => [[
                'ambiente_id' => 1,
                'productos' => [['product_id' => 99, 'quantity' => 1, 'product_state' => 'Buen estado']],
            ]],
            'Producto repetido' => [[
                'ambiente_id' => 1,
                'productos' => [
                    ['product_id' => 3, 'quantity' => 1, 'product_state' => 'Buen estado'],
                    ['product_id' => 3, 'quantity' => 2, 'product_state' => 'Mal estado'],
                ],
            ]],
        ];
    }
}

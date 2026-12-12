<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConsultaTablasRutaTest extends TestCase
{
    public function test_administrador_puede_entrar_al_modulo_de_consulta(): void
    {
        config(['services.qrdi.java_url' => null]);

        $this->withSession(['user_id' => 1, 'user_role' => 1])
            ->get('/consulta-tablas')
            ->assertRedirect('http://localhost:8080/consultaTablas');
    }

    public function test_usa_la_url_de_java_configurada(): void
    {
        config(['services.qrdi.java_url' => 'https://java.example.test']);

        $this->withSession(['user_id' => 1, 'user_role' => 1])
            ->get('/consulta-tablas')
            ->assertRedirect('https://java.example.test/consultaTablas');
    }

    public function test_usuario_sin_permiso_no_puede_entrar_al_modulo(): void
    {
        $this->withSession(['user_id' => 2, 'user_role' => 2])
            ->get('/consulta-tablas')
            ->assertForbidden();
    }
}

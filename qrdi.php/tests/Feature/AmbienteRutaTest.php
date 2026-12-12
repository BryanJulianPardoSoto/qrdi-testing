<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AmbienteRutaTest extends TestCase
{
    public function test_instructor_ve_la_pagina_de_laravel(): void
    {
        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->get('/ambiente')
            ->assertOk()
            ->assertViewIs('ambiente')
            ->assertSee('data-consult-url', false)
            ->assertSee('Aceptar asignación');
    }

    public function test_asignacion_reenvia_sesion_y_ambiente_a_java(): void
    {
        config(['services.qrdi.java_url' => 'http://java.test:8080']);
        Http::fake(['*' => Http::response(['success' => true, 'message' => 'Asignado'])]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->postJson('/ambiente/asignar', ['qr' => 'qr-123'])
            ->assertOk()
            ->assertJsonPath('message', 'Asignado');

        Http::assertSent(fn (Request $request) =>
            $request->url() === 'http://java.test:8080/ambiente/asignar'
            && $request->method() === 'POST'
            && $request['qr'] === 'qr-123'
            && $request->hasHeader('Cookie', 'JSESSIONID=sesion-java'));
    }

    public function test_asignacion_transmite_conflicto_de_java(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'message' => 'Ya asignado'], 409)]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->postJson('/ambiente/asignar', ['qr' => 'qr-123'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Ya asignado');
    }

    public function test_asignacion_requiere_sesion_java_y_codigo_qr(): void
    {
        Http::fake();
        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->postJson('/ambiente/asignar', ['qr' => 'qr-123'])
            ->assertUnauthorized();
        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->postJson('/ambiente/asignar', ['qr' => ''])
            ->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_usuario_sin_permiso_no_puede_asignar(): void
    {
        Http::fake();
        $this->withSession(['user_id' => 1, 'user_role' => 1])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->postJson('/ambiente/asignar', ['qr' => 'qr-123'])
            ->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_consulta_qr_reenvia_la_sesion_a_java(): void
    {
        config(['services.qrdi.java_url' => 'http://java.test:8080']);
        Http::fake(['*' => Http::response(['success' => true, 'ambiente' => ['id' => 3]])]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->getJson('/ambiente/consultar-qr?qr=qr-123')
            ->assertOk()
            ->assertJsonPath('ambiente.id', 3);

        Http::assertSent(fn (Request $request) =>
            $request->url() === 'http://java.test:8080/ambiente/consultar-qr?qr=qr-123'
            && $request->hasHeader('Cookie', 'JSESSIONID=sesion-java'));
    }

    public function test_consulta_sin_sesion_java_devuelve_401(): void
    {
        Http::fake();

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->getJson('/ambiente/consultar-qr?qr=qr-123')
            ->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_usuario_sin_permiso_no_puede_consultar(): void
    {
        Http::fake();

        $this->withSession(['user_id' => 1, 'user_role' => 1])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->getJson('/ambiente/consultar-qr?qr=qr-123')
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_error_de_java_se_transmite_al_cliente(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'message' => 'No asignado'], 403)]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->getJson('/ambiente/consultar-qr?qr=qr-123')
            ->assertForbidden()
            ->assertJsonPath('message', 'No asignado');
    }

    public function test_error_de_conexion_devuelve_502(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->getJson('/ambiente/consultar-qr?qr=qr-123')
            ->assertStatus(502)
            ->assertJsonPath('success', false);
    }

    public function test_respuesta_no_json_de_java_devuelve_502(): void
    {
        Http::fake(['*' => Http::response('<html>Error</html>', 500)]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->getJson('/ambiente/consultar-qr?qr=qr-123')
            ->assertStatus(502)
            ->assertJsonPath('success', false);
    }

    // ---------------------------------------------------------------------
    // Mi ambiente, entrega y visto bueno de recepción
    // ---------------------------------------------------------------------

    public function test_mi_asignacion_reenvia_la_sesion_a_java(): void
    {
        config(['services.qrdi.java_url' => 'http://java.test:8080']);
        Http::fake(['*' => Http::response(['success' => true, 'data' => ['estado' => 'assigned']])]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->getJson('/ambiente/mi-asignacion')
            ->assertOk()
            ->assertJsonPath('data.estado', 'assigned');

        Http::assertSent(fn (Request $request) =>
            $request->url() === 'http://java.test:8080/ambiente/mi-asignacion'
            && $request->hasHeader('Cookie', 'JSESSIONID=sesion-java'));
    }

    public function test_terminar_reenvia_la_observacion_a_java(): void
    {
        config(['services.qrdi.java_url' => 'http://java.test:8080']);
        Http::fake(['*' => Http::response(['success' => true, 'message' => 'Entrega enviada'])]);

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->postJson('/ambiente/terminar', ['observacion' => 'Proyector apagado'])
            ->assertOk();

        Http::assertSent(fn (Request $request) =>
            $request->url() === 'http://java.test:8080/ambiente/terminar'
            && $request->method() === 'POST'
            && $request['observacion'] === 'Proyector apagado');
    }

    public function test_terminar_rechaza_observacion_muy_larga(): void
    {
        Http::fake();

        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->postJson('/ambiente/terminar', ['observacion' => str_repeat('a', 501)])
            ->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_recepcion_ve_ambientes_asignados(): void
    {
        $this->withSession(['user_id' => 2, 'user_role' => 4])
            ->get('/ambientes_asignados')
            ->assertOk()
            ->assertViewIs('ambientes_asignados')
            ->assertSee('Entregas pendientes de visto bueno');
    }

    public function test_instructor_no_ve_ambientes_asignados(): void
    {
        $this->withSession(['user_id' => 1, 'user_role' => 5])
            ->get('/ambientes_asignados')
            ->assertForbidden();
    }

    public function test_recepcion_da_visto_bueno_en_java(): void
    {
        config(['services.qrdi.java_url' => 'http://java.test:8080']);
        Http::fake(['*' => Http::response(['success' => true, 'message' => 'Entrega aceptada'])]);

        $this->withSession(['user_id' => 2, 'user_role' => 4])
            ->withUnencryptedCookie('JSESSIONID', 'sesion-java')
            ->withCredentials()
            ->postJson('/ambientes_asignados/aceptar', ['assignmentId' => 10])
            ->assertOk()
            ->assertJsonPath('message', 'Entrega aceptada');

        Http::assertSent(fn (Request $request) =>
            $request->url() === 'http://java.test:8080/ambiente/asignaciones/aceptar'
            && $request['assignmentId'] == 10);
    }
}

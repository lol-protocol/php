<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Nucleo\Database;
use App\Repositories\Clientes\ClienteRepository;

/** La pantalla de corregir el rango de edad: formulario, valor invalido, guardado con su auditoria, y un anonimizado no se edita. */
final class CorregirRangoDeEdadPantallaTest extends HttpTestCase
{
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->id = (new ClienteRepository())->crear([
            'nombre' => 'Zoe Rango', 'email' => 'rango-http-' . uniqid() . '@example.com', 'segmento' => 'general', 'fecha_alta' => date('Y-m-d'),
            'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol', 'genero' => 'No especifica',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-30 years')),
        ]);
        $id = $this->id;
        $this->alTerminar(static function () use ($id): void {
            $db = Database::connection();
            $db->exec("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id = {$id}");
            $db->exec("DELETE FROM clientes WHERE id = {$id}");
        });
    }

    private function token(): string
    {
        return self::campoOculto($this->get("page=cliente-rango&id={$this->id}")['cuerpo'], 'csrf_token');
    }

    private function rango(): string
    {
        return (string) Database::connection()->query("SELECT rango_de_edad FROM clientes WHERE id = {$this->id}")->fetchColumn();
    }

    public function testLaFichaOfreceCorregirYElFormularioListaSoloAdultos(): void
    {
        self::assertStringContainsString("?page=cliente-rango&amp;id={$this->id}", $this->get("page=cliente&id={$this->id}")['cuerpo']);

        $form = $this->get("page=cliente-rango&id={$this->id}")['cuerpo'];
        self::assertStringContainsString('<option value="25-34" selected>', $form, 'preselecciona el de hoy');
        foreach (['18-24', '35-44', '45-54', '55-64', '65+'] as $r) {
            self::assertStringContainsString("<option value=\"{$r}\"", $form);
        }
        self::assertStringNotContainsString('Menor de 18', $form);
        self::assertStringNotContainsString('fecha_nacimiento', $form, 'no pide la fecha');
    }

    public function testGuardaYDejaAuditoriaSinDatosPersonales(): void
    {
        $resp = $this->post("page=cliente-rango&id={$this->id}", ['csrf_token' => $this->token(), 'rango_de_edad' => '45-54']);

        $this->assertStatus(302, $resp);
        self::assertStringContainsString("rango={$this->id}", $resp['cabeceras']);
        self::assertSame('45-54', $this->rango());
        self::assertStringContainsString('Rango de edad del cliente', $this->get("page=cliente&id={$this->id}&rango={$this->id}")['cuerpo']);

        $audit = (string) Database::connection()->query(
            "SELECT string_agg(detalle, ' | ') FROM auditoria WHERE entidad = 'cliente' AND entidad_id = {$this->id} AND accion = 'editar'"
        )->fetchColumn();
        self::assertSame("Cliente #{$this->id}: rango de edad 25-34 -> 45-54", $audit);
    }

    public function testUnValorQueNoEsDeLaListaSeRechaza(): void
    {
        foreach (['Menor de 18', '99-120', ''] as $malo) {
            $resp = $this->post("page=cliente-rango&id={$this->id}", ['csrf_token' => $this->token(), 'rango_de_edad' => $malo]);
            $this->assertStatus(200, $resp);
            self::assertStringContainsString('Elegí uno de los rangos de edad de la lista.', $resp['cuerpo']);
        }
        self::assertSame('25-34', $this->rango());
    }

    public function testUnClienteAnonimizadoSeMandaALaFicha(): void
    {
        Database::connection()->exec("UPDATE clientes SET anonimizado_en = now() WHERE id = {$this->id}");

        $this->assertStatus(302, $this->get("page=cliente-rango&id={$this->id}"));
        self::assertStringNotContainsString('Corregir rango de edad', $this->get("page=cliente&id={$this->id}")['cuerpo']);
    }

    public function testSinTokenCsrfNoSeGuarda(): void
    {
        $resp = $this->post("page=cliente-rango&id={$this->id}", ['rango_de_edad' => '65+']);

        $this->assertStatus(403, $resp);
        self::assertSame('25-34', $this->rango());
    }
}

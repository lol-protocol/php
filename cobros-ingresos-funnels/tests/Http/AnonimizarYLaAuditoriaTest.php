<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Nucleo\Database;
use App\Http\EnvioUnico;
use App\Repositories\Clientes\AnonimizacionRepository;
use App\Repositories\Clientes\ClienteRepository;

/**
 * Anonimizar tiene que sacar el NOMBRE del cliente tambien de la auditoria de lo que se le cargo: la de las boletas («Boleta #5 para
 * Zoe: ...»), los pagos («Pago #7 de Zoe: ...») y las devoluciones de las notas de credito («... devueltos a Zoe el ...»). Antes solo se
 * reescribia la entrada del alta del cliente, y el nombre seguia en esas, para siempre. El flujo es el real, por HTTP: son los
 * controladores los que escriben esas entradas. El cliente queda commiteado y se borra al terminar.
 */
final class AnonimizarYLaAuditoriaTest extends HttpTestCase
{
    private const NOMBRE = 'Ximena Auditable';
    private int $clienteId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clienteId = (new ClienteRepository())->crear([
            'nombre' => self::NOMBRE, 'email' => 'auditable-' . uniqid() . '@example.com', 'segmento' => 'general', 'fecha_alta' => '2020-01-01',
            'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol', 'genero' => 'No especifica',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-35 years')),
        ]);
        $id = $this->clienteId;
        $this->alTerminar(static function () use ($id): void {
            $db = Database::connection();
            $db->exec("DELETE FROM auditoria WHERE (entidad = 'cliente' AND entidad_id = {$id})
                OR (entidad = 'boleta' AND entidad_id IN (SELECT id FROM boletas WHERE cliente_id = {$id}))
                OR (entidad = 'pago' AND entidad_id IN (SELECT id FROM pagos WHERE cliente_id = {$id}))
                OR (entidad = 'nota_credito' AND entidad_id IN (SELECT id FROM notas_credito WHERE cliente_id = {$id}))");
            $db->exec("DELETE FROM notas_credito WHERE cliente_id = {$id}");
            $db->exec("DELETE FROM pagos WHERE cliente_id = {$id}");
            $db->exec("DELETE FROM boletas WHERE cliente_id = {$id}");
            $db->exec("DELETE FROM envios_formulario WHERE token IS NOT NULL AND creado_en > now() - interval '1 hour'");
            $db->exec("DELETE FROM clientes WHERE id = {$id}");
        });
    }

    /**
     * @param array<string, string|int> $datos
     * @return array{status: int, location: string|null, cuerpo: string, cabeceras: string}
     */
    private function enviar(string $pagina, array $datos): array
    {
        $formulario = $this->get($pagina)['cuerpo'];

        return $this->post($pagina, [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
        ] + $datos);
    }

    /** Boleta de 100 USD-equivalentes con un pago, anulada (nace una nota) y la nota devuelta: las tres cosas que auditan el nombre. */
    private function cargarTodo(): void
    {
        $this->assertStatus(302, $this->enviar('page=boleta-nueva', [
            'cliente_id' => $this->clienteId, 'concepto' => 'Servicio auditable', 'monto' => '100.00',
            'fecha_emision' => '2020-02-01', 'fecha_vencimiento' => '2020-03-01',
        ]));
        $boleta = (int) Database::connection()->query("SELECT id FROM boletas WHERE cliente_id = {$this->clienteId}")->fetchColumn();

        $this->assertStatus(302, $this->enviar("page=pago-nuevo&cliente_id={$this->clienteId}", [
            'cliente_id' => $this->clienteId, 'boleta_id' => $boleta, 'monto' => '40.00', 'fecha_pago' => '2020-02-10', 'metodo' => 'tarjeta',
        ]));

        $csrf = self::campoOculto($this->get("page=boleta-anular&id={$boleta}")['cuerpo'], 'csrf_token');
        $this->assertStatus(302, $this->post("page=boleta-anular&id={$boleta}", ['csrf_token' => $csrf]));

        $nota = (int) Database::connection()->query("SELECT id FROM notas_credito WHERE cliente_id = {$this->clienteId}")->fetchColumn();
        $csrf = self::campoOculto($this->get("page=nota-devolver&id={$nota}")['cuerpo'], 'csrf_token');
        $this->assertStatus(302, $this->post("page=nota-devolver&id={$nota}", ['csrf_token' => $csrf, 'fecha_devolucion' => date('Y-m-d')]));
    }

    /** @return list<array{entidad: string, accion: string, detalle: string}> toda la auditoria de lo del cliente, con su detalle */
    private function auditoriaDelCliente(): array
    {
        $id = $this->clienteId;

        /** @var list<array{entidad: string, accion: string, detalle: string}> $filas */
        $filas = Database::connection()->query(
            "SELECT entidad, accion, detalle FROM auditoria
             WHERE (entidad = 'cliente' AND entidad_id = {$id})
                OR (entidad = 'boleta' AND entidad_id IN (SELECT id FROM boletas WHERE cliente_id = {$id}))
                OR (entidad = 'pago' AND entidad_id IN (SELECT id FROM pagos WHERE cliente_id = {$id}))
                OR (entidad = 'nota_credito' AND entidad_id IN (SELECT id FROM notas_credito WHERE cliente_id = {$id}))
             ORDER BY id"
        )->fetchAll();

        return $filas;
    }

    public function testElNombreSeEscribeEnLaAuditoriaDeLoQueSeLeCarga(): void
    {
        $this->cargarTodo();

        $conNombre = array_filter($this->auditoriaDelCliente(), static fn (array $a): bool => str_contains($a['detalle'], self::NOMBRE));
        self::assertGreaterThanOrEqual(3, count($conNombre), 'boleta, pago y devolucion llevan el nombre: si esto cambia, la anonimizacion tiene que seguirlo');
    }

    public function testAnonimizarSacaElNombreDeTodaLaAuditoriaDelCliente(): void
    {
        $this->cargarTodo();

        (new AnonimizacionRepository())->anonimizarYAuditar($this->clienteId, 'prueba');

        foreach ($this->auditoriaDelCliente() as $a) {
            self::assertStringNotContainsString('Ximena', $a['detalle'], "{$a['entidad']} {$a['accion']}: {$a['detalle']}");
            self::assertStringNotContainsString('Auditable', $a['detalle'], "{$a['entidad']} {$a['accion']}: {$a['detalle']}");
        }
    }

    public function testDeshacerDevuelveLaAuditoriaTalCualEra(): void
    {
        $this->cargarTodo();
        $antes = $this->auditoriaDelCliente();

        $repo = new AnonimizacionRepository();
        $repo->anonimizarYAuditar($this->clienteId, 'prueba');
        $repo->deshacerYAuditar($this->clienteId, 'prueba');

        // Menos las dos entradas nuevas de anonimizar y deshacer, la auditoria es exactamente la de antes.
        $despues = array_values(array_filter($this->auditoriaDelCliente(), static fn (array $a): bool => !in_array($a['accion'], ['anonimizar', 'deshacer'], true)));
        self::assertSame($antes, $despues);
    }

    /** Dos clientes pueden llamarse igual (el nombre no es unico): anonimizar a uno no puede tocar la auditoria del otro. */
    public function testNoTocaLaAuditoriaDeUnHomonimo(): void
    {
        $homonimo = (new ClienteRepository())->crear([
            'nombre' => self::NOMBRE, 'email' => 'homonimo-' . uniqid() . '@example.com', 'segmento' => 'general', 'fecha_alta' => '2020-01-01',
            'pais_codigo' => 'AR', 'ciudad' => 'Salta', 'idioma' => 'Espanol', 'genero' => 'No especifica',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-50 years')),
        ]);
        $this->alTerminar(static function () use ($homonimo): void {
            $db = Database::connection();
            $db->exec("DELETE FROM auditoria WHERE entidad = 'boleta' AND entidad_id IN (SELECT id FROM boletas WHERE cliente_id = {$homonimo})");
            $db->exec("DELETE FROM boletas WHERE cliente_id = {$homonimo}");
            $db->exec("DELETE FROM clientes WHERE id = {$homonimo}");
        });
        $this->assertStatus(302, $this->enviar('page=boleta-nueva', [
            'cliente_id' => $homonimo, 'concepto' => 'Del homonimo', 'monto' => '10.00', 'fecha_emision' => '2020-02-01', 'fecha_vencimiento' => '2020-03-01',
        ]));
        $this->cargarTodo();

        (new AnonimizacionRepository())->anonimizarYAuditar($this->clienteId, 'prueba');

        $delHomonimo = (string) Database::connection()->query(
            "SELECT a.detalle FROM auditoria a JOIN boletas b ON a.entidad = 'boleta' AND a.entidad_id = b.id WHERE b.cliente_id = {$homonimo}"
        )->fetchColumn();
        self::assertStringContainsString('para ' . self::NOMBRE . ':', $delHomonimo, 'el homonimo conserva lo suyo');
        self::assertSame(self::NOMBRE, (new ClienteRepository())->porId($homonimo)['nombre'] ?? null);
    }

    /** Un cliente de prueba (con su auditoria y lo que se le cargue) que se borra al terminar. */
    private function otroCliente(string $nombre): int
    {
        $id = (new ClienteRepository())->crear([
            'nombre' => $nombre, 'email' => 'otro-' . uniqid() . '@example.com', 'segmento' => 'general', 'fecha_alta' => '2020-01-01',
            'pais_codigo' => 'AR', 'ciudad' => 'Salta', 'idioma' => 'Espanol', 'genero' => 'No especifica',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-40 years')),
        ]);
        $this->alTerminar(static function () use ($id): void {
            $db = Database::connection();
            $db->exec("DELETE FROM auditoria WHERE (entidad = 'cliente' AND entidad_id = {$id})
                OR (entidad = 'pago' AND entidad_id IN (SELECT id FROM pagos WHERE cliente_id = {$id}))
                OR (entidad = 'boleta' AND entidad_id IN (SELECT id FROM boletas WHERE cliente_id = {$id}))");
            $db->exec("DELETE FROM pagos WHERE cliente_id = {$id}");
            $db->exec("DELETE FROM boletas WHERE cliente_id = {$id}");
            $db->exec("DELETE FROM clientes WHERE id = {$id}");
        });

        return $id;
    }

    /** Un anticipo (pago sin boleta) de $monto del cliente, por la pantalla: es lo que escribe la entrada «Pago #N de NOMBRE: ...». */
    private function anticipoDe(int $cliente, string $monto): void
    {
        $this->assertStatus(302, $this->enviar("page=pago-nuevo&cliente_id={$cliente}", [
            'cliente_id' => $cliente, 'boleta_id' => '', 'monto' => $monto, 'fecha_pago' => '2020-02-10', 'metodo' => 'tarjeta',
        ]));
    }

    private function detalleDelPagoDe(int $cliente): string
    {
        return (string) Database::connection()->query(
            "SELECT a.detalle FROM auditoria a JOIN pagos p ON a.entidad = 'pago' AND a.entidad_id = p.id AND a.accion = 'crear' WHERE p.cliente_id = {$cliente}"
        )->fetchColumn();
    }

    /** El nombre solo se reemplaza en su sitio exacto del texto: un cliente que se llama «Pago» no rompe el «Pago #N» del principio. */
    public function testUnNombreQueEsUnaPalabraDelTextoNoRompeLaEntrada(): void
    {
        $pago = $this->otroCliente('Pago');
        $this->anticipoDe($pago, '12.00');
        self::assertStringStartsWith('Pago #', $this->detalleDelPagoDe($pago));

        (new AnonimizacionRepository())->anonimizarYAuditar($pago, 'prueba');

        $detalle = $this->detalleDelPagoDe($pago);
        self::assertStringStartsWith('Pago #', $detalle, 'el principio del texto sigue siendo el de siempre');
        self::assertStringContainsString(' de ' . AnonimizacionRepository::nombreAnonimo($pago) . ': ', $detalle);
        self::assertStringNotContainsString(AnonimizacionRepository::nombreAnonimo($pago) . ' #', $detalle, 'no se reemplazo la palabra suelta');
    }

    /** Deshacer a uno no puede devolverle el nombre a otro que sigue anonimizado. */
    public function testDeshacerUnClienteNoDevuelveElNombreDeOtroQueSigueAnonimizado(): void
    {
        $otro = $this->otroCliente('Zoe Sigueanonima');
        $this->anticipoDe($otro, '7.00');
        $this->cargarTodo();

        $repo = new AnonimizacionRepository();
        $repo->anonimizarYAuditar($otro, 'prueba');
        $repo->anonimizarYAuditar($this->clienteId, 'prueba');
        $repo->deshacerYAuditar($this->clienteId, 'prueba');

        self::assertStringNotContainsString('Zoe', $this->detalleDelPagoDe($otro), 'el otro sigue anonimizado: su auditoria tambien');
        self::assertStringContainsString(self::NOMBRE, implode(' ', array_column($this->auditoriaDelCliente(), 'detalle')), 'el que se deshizo recupera la suya');
    }
}

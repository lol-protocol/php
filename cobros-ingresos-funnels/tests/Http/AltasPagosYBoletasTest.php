<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Nucleo\Database;
use App\Repositories\Pagos\PagoRepository;

/**
 * Los errores del alta de pagos y boletas, los métodos de pago y las boletas anuladas; ver AltasTestCase.
 */
final class AltasPagosYBoletasTest extends AltasTestCase
{
    /**
     * Regresion: tras un error de validacion, "Nuevo pago" devolvia el formulario
     * vacio y la boleta elegida volvia a "Anticipo": quien corregia solo el
     * monto y reenviaba registraba el pago sin boleta, sin ningun aviso.
     */
    public function testUnErrorEnNuevoPagoConservaLoQueElUsuarioElegio(): void
    {
        $boletaId = $this->boletaDePrueba();

        $respuesta = $this->post(self::PAGO_NUEVO, $this->datosDePago($boletaId, ['monto' => '999999.00', 'fecha_pago' => '2020-03-05']));

        $this->assertStatus(200, $respuesta);
        $cuerpo = $respuesta['cuerpo'];
        self::assertStringContainsString('El monto supera el saldo pendiente de la boleta.', $cuerpo);
        self::assertMatchesRegularExpression('/<option value="' . $boletaId . '"\s+selected/', $cuerpo, 'la boleta elegida sigue elegida');
        self::assertMatchesRegularExpression('/name="monto"[^>]*value="999999.00"/', $cuerpo);
        self::assertMatchesRegularExpression('/name="fecha_pago"[^>]*value="2020-03-05"/', $cuerpo);
        self::assertMatchesRegularExpression('/<option value="tarjeta"\s+selected/', $cuerpo);
        self::assertSame(0, self::pagosDe($boletaId));
    }

    /**
     * Regresion: el metodo de pago solo lo restringia el <select> del navegador.
     * Un POST con "bitcoin" se guardaba y aparecia como una barra mas en Pagos.
     */
    public function testNuevoPagoRechazaUnMetodoFueraDeLaLista(): void
    {
        // Si la validacion faltara, el pago queda commiteado: se borra igual.
        $this->alTerminar(static function (): void {
            $db = Database::connection();
            $db->exec("DELETE FROM auditoria WHERE entidad = 'pago' AND entidad_id IN (SELECT id FROM pagos WHERE metodo = 'bitcoin')");
            $db->exec("DELETE FROM pagos WHERE metodo = 'bitcoin'");
        });

        $respuesta = $this->post(self::PAGO_NUEVO, $this->datosDePago('', ['monto' => '12.34', 'fecha_pago' => '2020-04-01', 'metodo' => 'bitcoin']));

        $this->assertRechazado('Elegí un método de pago válido.', $respuesta);
        self::assertSame(0, self::contar("SELECT COUNT(*) FROM pagos WHERE metodo = 'bitcoin'", []));
    }

    public function testEditarPagoRechazaUnMetodoFueraDeLaLista(): void
    {
        $pagoId = $this->pagoDePrueba($this->boletaDePrueba());
        $formulario = $this->get("page=pago-editar&id={$pagoId}")['cuerpo'];

        $respuesta = $this->post("page=pago-editar&id={$pagoId}", [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            'monto' => '100.00',
            'fecha_pago' => '2020-01-15',
            'metodo' => 'bitcoin',
        ]);

        $this->assertRechazado('Elegí un método de pago válido.', $respuesta);
        $pago = (new PagoRepository())->porId($pagoId);
        self::assertNotNull($pago);
        self::assertSame('tarjeta', $pago['metodo'], 'el pago quedo como estaba');
    }

    /**
     * Regresion de la ronda anterior: con la boleta anulada (y su nota de
     * credito emitida), tocar el pago descontaba la plata dos veces.
     */
    public function testElPagoDeUnaBoletaAnuladaNoSePuedeAnularNiEditar(): void
    {
        $boletaId = $this->boletaDePrueba();
        $pagoId = $this->pagoDePrueba($boletaId);
        $csrf = self::campoOculto($this->get("page=boleta-anular&id={$boletaId}")['cuerpo'], 'csrf_token');

        $this->assertStatus(302, $this->post("page=boleta-anular&id={$boletaId}", ['csrf_token' => $csrf]));
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM notas_credito WHERE boleta_id = :id', [':id' => $boletaId]));

        $this->assertStatus(409, $this->get("page=pago-anular&id={$pagoId}"));
        $this->assertStatus(409, $this->post("page=pago-anular&id={$pagoId}", ['csrf_token' => $csrf]));
        $this->assertStatus(409, $this->post("page=pago-editar&id={$pagoId}", [
            'csrf_token' => $csrf, 'monto' => '50.00', 'fecha_pago' => '2020-01-15', 'metodo' => 'tarjeta',
        ]));
        $pago = (new PagoRepository())->porId($pagoId);
        self::assertNotNull($pago);
        self::assertFalse($pago['anulada'], 'el pago quedo como estaba');
    }

    public function testElConceptoDeUnaBoletaTieneUnLargoMaximoEnElAltaYEnLaEdicion(): void
    {
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $csrf = self::campoOculto($formulario, 'csrf_token');
        $demasiado = str_repeat('x', 201);
        $mensaje = 'El concepto no puede superar los 200 caracteres.';
        // Si la validacion se rompiera, el alta guardaria esta boleta: que no quede para envenenar la proxima corrida.
        $this->borrarBoletasAlTerminar('concepto', $demasiado);

        $alta = $this->post(self::BOLETA_NUEVA, $this->datosDeBoleta(['concepto' => $demasiado]));
        $this->assertRechazado($mensaje, $alta);
        self::assertSame(0, self::boletasCon($demasiado));

        $boletaId = $this->boletaDePrueba();
        $edicion = $this->post("page=boleta-editar&id={$boletaId}", [
            'csrf_token' => $csrf, 'concepto' => $demasiado, 'monto' => '900.00',
            'fecha_emision' => '2020-01-01', 'fecha_vencimiento' => '2020-02-01',
        ]);
        $this->assertRechazado($mensaje, $edicion);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE id = :id AND concepto = :c', [':id' => $boletaId, ':c' => $demasiado]));
    }
}

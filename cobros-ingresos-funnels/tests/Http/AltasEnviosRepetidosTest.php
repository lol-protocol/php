<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\EnvioUnico;

/**
 * Los dobles envíos y los envíos sin token de las altas; ver AltasTestCase.
 */
final class AltasEnviosRepetidosTest extends AltasTestCase
{
    /**
     * Reproduce el caso real: el mismo formulario de "Nuevo pago" enviado dos
     * veces (el doble clic llega antes de la redireccion) registraba dos
     * pagos iguales. Ahora el segundo envio recibe la misma redireccion.
     */
    public function testUnDobleEnvioDeNuevoPagoRegistraUnSoloPago(): void
    {
        $boletaId = $this->boletaDePrueba();
        $datos = $this->datosDePago($boletaId);

        $primero = $this->post(self::PAGO_NUEVO, $datos);
        $segundo = $this->post(self::PAGO_NUEVO, $datos);

        $this->assertStatus(302, $primero);
        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location'], 'el reenvio va a donde fue el primero');
        self::assertSame(1, self::pagosDe($boletaId));
    }

    /**
     * El reenvio se reconoce ANTES de validar el saldo: si el pago salda la boleta, validarlo otra vez diria que
     * el monto pasa del saldo (que ya es cero) y mostraria un error aunque el pago se hizo bien. Lo cubren dos
     * comprobaciones en capas (EnvioUnico::redirigirSiYaSeUso y la que se repite bajo el candado de la boleta);
     * esta prueba falla si se quitan las dos.
     */
    public function testElReenvioDeUnPagoQueSaldaLaBoletaNoMuestraErrorDeSaldo(): void
    {
        $boletaId = $this->boletaDePrueba();
        $datos = $this->datosDePago($boletaId, ['monto' => '1000.00']);

        $primero = $this->post(self::PAGO_NUEVO, $datos);
        $segundo = $this->post(self::PAGO_NUEVO, $datos);

        $this->assertStatus(302, $primero);
        $this->assertStatus(302, $segundo, 'el reenvio redirige; no vuelve a validar contra un saldo que ya es cero');
        self::assertSame($primero['location'], $segundo['location']);
        self::assertSame(1, self::pagosDe($boletaId));
    }

    public function testUnDobleEnvioDeNuevaBoletaCreaUnaSola(): void
    {
        $concepto = 'Boleta doble envio ' . uniqid();
        $datos = $this->datosDeBoleta(['concepto' => $concepto]);

        $primero = $this->post(self::BOLETA_NUEVA, $datos);
        $this->assertStatus(302, $primero);
        $id = self::idDeLaRedireccion($primero, 'creada');
        $this->alTerminar(static fn () => self::borrarBoletaConTodo($id));

        $segundo = $this->post(self::BOLETA_NUEVA, $datos);

        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location']);
        self::assertSame(1, self::boletasCon($concepto));
    }

    /**
     * Regresion: cliente-nuevo era el unico alta sin EnvioUnico. El doble
     * envio no duplicaba el cliente (el email es UNIQUE) pero el reenvio
     * chocaba contra esa constraint y mostraba "ya existe" en vez de
     * redirigir como boleta-nueva y pago-nuevo.
     */
    public function testUnDobleEnvioDeNuevoClienteCreaUnoSolo(): void
    {
        $email = self::emailNuevo('cliente-doble');
        $datos = $this->datosDeCliente($email);

        $primero = $this->post(self::CLIENTE_NUEVO, $datos);
        $this->assertStatus(302, $primero);

        $segundo = $this->post(self::CLIENTE_NUEVO, $datos);

        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location'], 'el reenvio va a donde fue el primero, no a un error de email duplicado');
        self::assertSame(1, self::clientesCon($email));
    }

    public function testUnAltaSinTokenDeEnvioNoCreaNadaYPideRecargar(): void
    {
        $boletaId = $this->boletaDePrueba();

        $respuesta = $this->post(self::PAGO_NUEVO, array_diff_key($this->datosDePago($boletaId), [EnvioUnico::CAMPO => true]));

        $this->assertRechazado(htmlspecialchars(EnvioUnico::MENSAJE_SIN_TOKEN), $respuesta);
        self::assertSame(0, self::pagosDe($boletaId));
    }

    public function testUnaBoletaSinTokenDeEnvioNoSeCreaYPideRecargar(): void
    {
        $concepto = 'Boleta sin token ' . uniqid();
        $this->borrarBoletasAlTerminar('concepto', $concepto);

        $respuesta = $this->post(self::BOLETA_NUEVA, array_diff_key($this->datosDeBoleta(['concepto' => $concepto]), [EnvioUnico::CAMPO => true]));

        $this->assertRechazado(htmlspecialchars(EnvioUnico::MENSAJE_SIN_TOKEN), $respuesta);
        self::assertSame(0, self::boletasCon($concepto));
    }

    public function testUnaBoletaDeUnClienteQueNoExisteSeRechazaSinCrearNada(): void
    {
        $concepto = 'Boleta de nadie ' . uniqid();
        $this->borrarBoletasAlTerminar('concepto', $concepto);

        $respuesta = $this->post(self::BOLETA_NUEVA, $this->datosDeBoleta(['cliente_id' => 999999999, 'concepto' => $concepto, 'monto' => '10.00']));

        $this->assertRechazado('Elegí un cliente válido.', $respuesta);
        self::assertSame(0, self::boletasCon($concepto));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Http\EnvioUnico;
use App\Nucleo\Database;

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
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '10.00',
            'fecha_pago' => '2020-01-20',
            'metodo' => 'tarjeta',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);
        $segundo = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);

        $this->assertStatus(302, $primero);
        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location'], 'el reenvio va a donde fue el primero');
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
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
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '1000.00',
            'fecha_pago' => '2020-01-20',
            'metodo' => 'tarjeta',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);
        $segundo = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, $datos);

        $this->assertStatus(302, $primero);
        $this->assertStatus(302, $segundo, 'el reenvio redirige; no vuelve a validar contra un saldo que ya es cero');
        self::assertSame($primero['location'], $segundo['location']);
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
    }

    public function testUnDobleEnvioDeNuevaBoletaCreaUnaSola(): void
    {
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $concepto = 'Boleta doble envio ' . uniqid();
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'cliente_id' => self::CLIENTE,
            'concepto' => $concepto,
            'monto' => '500.00',
            'fecha_emision' => '2020-03-01',
            'fecha_vencimiento' => '2020-04-01',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=boleta-nueva', $datos);
        $this->assertStatus(302, $primero);
        $id = self::idDeLaRedireccion($primero, 'creada');
        $this->alTerminar(static fn () => self::borrarBoletaConTodo($id));

        $segundo = $this->post('page=boleta-nueva', $datos);

        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location']);
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]));
    }

    /**
     * Regresion: cliente-nuevo era el unico alta sin EnvioUnico. El doble
     * envio no duplicaba el cliente (el email es UNIQUE) pero el reenvio
     * chocaba contra esa constraint y mostraba "ya existe" en vez de
     * redirigir como boleta-nueva y pago-nuevo.
     */
    public function testUnDobleEnvioDeNuevoClienteCreaUnoSolo(): void
    {
        $formulario = $this->get('page=cliente-nuevo')['cuerpo'];
        $email = 'cliente-doble-' . uniqid() . '@example.com';
        $datos = [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            EnvioUnico::CAMPO => self::campoOculto($formulario, EnvioUnico::CAMPO),
            'nombre' => 'Cliente doble envio',
            'email' => $email,
            'pais_codigo' => 'AR',
            'ciudad' => 'Rosario',
            'idioma' => 'Espanol',
            'genero' => 'No especifica',
            'fecha_nacimiento' => '1990-05-05',
            'sin_restricciones' => '1',
            'segmento' => 'general',
        ];
        $this->olvidarToken($datos[EnvioUnico::CAMPO]);

        $primero = $this->post('page=cliente-nuevo', $datos);
        $this->assertStatus(302, $primero);
        $id = self::idDeLaRedireccion($primero, 'id');
        $this->alTerminar(static fn () => self::borrarEntidad('clientes', 'cliente', $id));

        $segundo = $this->post('page=cliente-nuevo', $datos);

        $this->assertStatus(302, $segundo);
        self::assertSame($primero['location'], $segundo['location'], 'el reenvio va a donde fue el primero, no a un error de email duplicado');
        self::assertSame(1, self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]));
    }

    public function testUnAltaSinTokenDeEnvioNoCreaNadaYPideRecargar(): void
    {
        $boletaId = $this->boletaDePrueba();
        $formulario = $this->get('page=pago-nuevo&cliente_id=' . self::CLIENTE)['cuerpo'];

        $respuesta = $this->post('page=pago-nuevo&cliente_id=' . self::CLIENTE, [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            'cliente_id' => self::CLIENTE,
            'boleta_id' => $boletaId,
            'monto' => '10.00',
            'fecha_pago' => '2020-01-20',
            'metodo' => 'tarjeta',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString(htmlspecialchars(EnvioUnico::MENSAJE_SIN_TOKEN), $respuesta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]));
    }

    public function testUnaBoletaSinTokenDeEnvioNoSeCreaYPideRecargar(): void
    {
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $concepto = 'Boleta sin token ' . uniqid();
        $this->limpiarBoletasConConcepto($concepto);

        $respuesta = $this->post('page=boleta-nueva', [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'),
            'cliente_id' => self::CLIENTE, 'concepto' => $concepto, 'monto' => '10.00',
            'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString(htmlspecialchars(EnvioUnico::MENSAJE_SIN_TOKEN), $respuesta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]));
    }

    public function testUnaBoletaDeUnClienteQueNoExisteSeRechazaSinCrearNada(): void
    {
        $formulario = $this->get('page=boleta-nueva')['cuerpo'];
        $envio = self::campoOculto($formulario, EnvioUnico::CAMPO);
        $this->olvidarToken($envio);
        $concepto = 'Boleta de nadie ' . uniqid();
        $this->limpiarBoletasConConcepto($concepto);

        $respuesta = $this->post('page=boleta-nueva', [
            'csrf_token' => self::campoOculto($formulario, 'csrf_token'), EnvioUnico::CAMPO => $envio,
            'cliente_id' => 999999999, 'concepto' => $concepto, 'monto' => '10.00',
            'fecha_emision' => '2020-03-01', 'fecha_vencimiento' => '2020-04-01',
        ]);

        $this->assertStatus(200, $respuesta);
        self::assertStringContainsString('Elegí un cliente válido.', $respuesta['cuerpo']);
        self::assertSame(0, self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]));
    }

    /** Si la validacion se rompiera, el alta guardaria la boleta: que no quede para envenenar la proxima corrida. */
    private function limpiarBoletasConConcepto(string $concepto): void
    {
        $this->alTerminar(static function () use ($concepto): void {
            $db = Database::connection();
            $db->prepare("DELETE FROM auditoria WHERE entidad = 'boleta' AND entidad_id IN (SELECT id FROM boletas WHERE concepto = :c)")->execute([':c' => $concepto]);
            $db->prepare('DELETE FROM boletas WHERE concepto = :c')->execute([':c' => $concepto]);
        });
    }
}

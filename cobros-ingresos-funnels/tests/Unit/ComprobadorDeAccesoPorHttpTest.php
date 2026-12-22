<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Acceso\ComprobadorDeAcceso;

/**
 * El comprobador contra un panel de verdad (php -S local); ver ComprobadorDeAccesoTest.
 */
final class ComprobadorDeAccesoPorHttpTest extends PanelDePruebaTestCase
{
    // ---- por HTTP de verdad ----

    public function testPorHttpUnPanelQuePideCredencialesEstaProtegido(): void
    {
        foreach (['cerrado', 'cerrado-con-403'] as $modo) {
            $informe = (new ComprobadorDeAcceso())->comprobar(self::$base . '/' . $modo);

            self::assertSame(ComprobadorDeAcceso::PROTEGIDO, $informe['resultado'], $modo);
        }
    }

    public function testPorHttpUnPanelQueContestaEstaAbierto(): void
    {
        $informe = (new ComprobadorDeAcceso())->comprobar(self::$base . '/abierto');

        self::assertSame(ComprobadorDeAcceso::ABIERTO, $informe['resultado']);
        self::assertSame(200, $informe['pantallas'][0]['estado']);
    }

    public function testPorHttpUnPanelProtegidoSoloEnLaRaizSeDetectaAbierto(): void
    {
        $informe = (new ComprobadorDeAcceso())->comprobar(self::$base . '/mixto');

        self::assertSame(ComprobadorDeAcceso::ABIERTO, $informe['resultado']);
        self::assertSame(401, $informe['pantallas'][0]['estado']);
    }

    public function testPorHttpUnaRedireccionNoSeSigueYQuedaInconclusa(): void
    {
        $informe = (new ComprobadorDeAcceso())->comprobar(self::$base . '/redirige');

        self::assertSame(ComprobadorDeAcceso::INCONCLUSO, $informe['resultado']);
        self::assertSame(301, $informe['pantallas'][0]['estado']);
        self::assertStringContainsString('https://panel.ejemplo.com/', (string) $informe['pantallas'][0]['detalle']);
    }

    public function testPorHttpUnServidorCaidoQuedaInconcluso(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($socket);
        $puerto = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);   // nadie escucha en ese puerto

        $informe = (new ComprobadorDeAcceso())->comprobar("http://127.0.0.1:{$puerto}");

        self::assertSame(ComprobadorDeAcceso::INCONCLUSO, $informe['resultado']);
        self::assertNull($informe['pantallas'][0]['estado']);
        self::assertStringContainsString('no se pudo conectar', (string) $informe['pantallas'][0]['detalle']);
    }
}

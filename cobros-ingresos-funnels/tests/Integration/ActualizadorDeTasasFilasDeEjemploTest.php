<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Tasas\ActualizadorDeTasas;
use PDOException;

/**
 * Las filas que se grabaron con la tasa de ejemplo (migración 011) y cómo se vuelven a expresar; ver ActualizadorDeTasasTest.
 */
final class ActualizadorDeTasasFilasDeEjemploTest extends ActualizadorDeTasasTestCase
{
    public function testLaPrimeraTasaRealVuelveAExpresarLoQueSeGraboConLaDeEjemplo(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $ids = $this->movimientosEn($moneda);

        $informe = (new ActualizadorDeTasas())->aplicar($this->fuente([$moneda => 100]), 'fuente-de-prueba', ahora: $this->ahora);

        self::assertSame('0.01000000', $this->moneda($moneda)['tasa_a_usd']);
        self::assertSame('0.01000000', $this->tasaDe('boletas', $ids['boleta']));
        self::assertSame('0.01000000', $this->tasaDe('pagos', $ids['pago']));
        self::assertSame('0.01000000', $this->tasaDe('notas_credito', $ids['nota']));
        self::assertSame([$moneda => ['boletas' => 1, 'pagos' => 1, 'notas_credito' => 1]], array_intersect_key($informe['reexpresadas'], [$moneda => 1]));
    }

    public function testDespuesDeLaPrimeraCargaLasFilasYaNoSeMueven(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $ids = $this->movimientosEn($moneda);
        $actualizador = new ActualizadorDeTasas();
        $actualizador->aplicar($this->fuente([$moneda => 100]), 'fuente-de-prueba', ahora: $this->ahora);

        $segunda = $actualizador->aplicar($this->fuente([$moneda => 125]), 'fuente-de-prueba', ahora: $this->ahora->modify('+1 day'));

        self::assertSame('0.00800000', $this->moneda($moneda)['tasa_a_usd'], 'la moneda si cambio');
        self::assertArrayNotHasKey($moneda, $segunda['reexpresadas']);
        self::assertSame('0.01000000', $this->tasaDe('boletas', $ids['boleta']), 'las filas conservan la tasa de su dia');
        self::assertSame('0.01000000', $this->tasaDe('pagos', $ids['pago']));
        self::assertSame('0.01000000', $this->tasaDe('notas_credito', $ids['nota']));
    }

    public function testUnaFilaConOtraTasaGrabadaNoSeToca(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $ids = $this->movimientosEn($moneda);
        Database::connection()->prepare('UPDATE pagos SET tasa_a_usd = 0.5 WHERE id = :id')->execute([':id' => $ids['pago']]);

        $informe = (new ActualizadorDeTasas())->aplicar($this->fuente([$moneda => 100]), 'fuente-de-prueba', ahora: $this->ahora);

        self::assertSame('0.50000000', $this->tasaDe('pagos', $ids['pago']), 'la que no era la de ejemplo se respeta');
        self::assertSame('0.01000000', $this->tasaDe('boletas', $ids['boleta']));
        self::assertSame(['boletas' => 1, 'pagos' => 0, 'notas_credito' => 1], $informe['reexpresadas'][$moneda]);
    }

    public function testUnaMonedaSinDatoEnLaFuenteConservaSusFilas(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $ids = $this->movimientosEn($moneda);
        $ejemplo = $this->moneda($moneda)['tasa_a_usd'];

        $informe = (new ActualizadorDeTasas())->aplicar($this->fuente([$moneda => null]), 'fuente-de-prueba', ahora: $this->ahora);

        self::assertArrayNotHasKey($moneda, $informe['reexpresadas']);
        self::assertSame($ejemplo, $this->tasaDe('boletas', $ids['boleta']));
    }

    public function testSiLaTasaRealCoincideConLaDeEjemploNoHayNadaQueVolverAExpresar(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $ids = $this->movimientosEn($moneda);
        $ejemplo = $this->moneda($moneda)['tasa_a_usd'];

        $informe = (new ActualizadorDeTasas())->aplicar($this->fuente([$moneda => 1 / (float) $ejemplo]), 'fuente-de-prueba', ahora: $this->ahora);

        self::assertArrayNotHasKey($moneda, $informe['reexpresadas']);
        self::assertSame($ejemplo, $this->tasaDe('boletas', $ids['boleta']));
    }

    public function testSimularCuentaLasFilasSinTocarlas(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $ids = $this->movimientosEn($moneda);
        $ejemplo = $this->moneda($moneda)['tasa_a_usd'];

        $informe = (new ActualizadorDeTasas())->aplicar($this->fuente([$moneda => 100]), 'fuente-de-prueba', simular: true, ahora: $this->ahora);

        self::assertSame(['boletas' => 1, 'pagos' => 1, 'notas_credito' => 1], $informe['reexpresadas'][$moneda]);
        self::assertSame($ejemplo, $this->tasaDe('boletas', $ids['boleta']));
        self::assertSame($ejemplo, $this->tasaDe('pagos', $ids['pago']));
        self::assertSame($ejemplo, $this->tasaDe('notas_credito', $ids['nota']));
    }

    public function testLaAuditoriaDiceCuantasFilasSeVolvieronAExpresar(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $this->movimientosEn($moneda);

        $informe = (new ActualizadorDeTasas())->aplicar($this->fuente([$moneda => 100]), 'fuente-de-prueba', ahora: $this->ahora);

        // Los totales de la auditoria son la suma de lo que el informe cuenta por moneda (puede haber mas monedas
        // con filas de ejemplo que la de esta prueba): cada tabla con su propio numero.
        $total = ['boletas' => 0, 'pagos' => 0, 'notas_credito' => 0];
        foreach ($informe['reexpresadas'] as $cuenta) {
            foreach ($cuenta as $tabla => $cantidad) {
                $total[$tabla] += $cantidad;
            }
        }
        self::assertGreaterThan(0, $total['notas_credito'], 'la prueba tiene que mover al menos una nota de credito');

        $detalle = (string) Database::connection()->query("SELECT detalle FROM auditoria WHERE entidad = 'monedas' ORDER BY id DESC LIMIT 1")->fetchColumn();
        self::assertStringContainsString(
            "filas que pasan de la tasa de ejemplo a la real: {$total['boletas']} boletas, {$total['pagos']} pagos, {$total['notas_credito']} notas de crédito",
            $detalle
        );
    }

    /** Si volver a expresar las filas falla, tampoco queda actualizada ninguna moneda. */
    public function testSiFallaAlVolverAExpresarLasFilasNoQuedaNadaActualizado(): void
    {
        $moneda = $this->monedaSinMovimientos();
        $ids = $this->movimientosEn($moneda);
        $ejemplo = $this->moneda($moneda)['tasa_a_usd'];
        Database::connection()->exec('ALTER TABLE boletas ADD CONSTRAINT prueba_tasa CHECK (tasa_a_usd <> 0.01)');

        try {
            (new ActualizadorDeTasas())->aplicar($this->fuente([$moneda => 100]), 'fuente-de-prueba', ahora: $this->ahora);
            self::fail('la restriccion tenia que frenar la re-expresion de las boletas');
        } catch (PDOException $e) {
            self::assertStringContainsString('prueba_tasa', $e->getMessage());
        }

        self::assertSame(0, $this->conFechaEnLaBase(), 'ninguna moneda quedo actualizada');
        self::assertSame($ejemplo, $this->moneda($moneda)['tasa_a_usd']);
        self::assertSame($ejemplo, $this->tasaDe('boletas', $ids['boleta']));
        self::assertSame($ejemplo, $this->tasaDe('pagos', $ids['pago']));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\Apoyo\Comando;

/**
 * El comando bin/respaldar.php corrido en otro proceso; ver RespaldoDeLaBaseTest.
 */
final class RespaldoComandoTest extends RespaldoTestCase
{
    // ---- el comando ----

    public function testElComandoRespaldaYLoCuenta(): void
    {
        $resultado = Comando::ejecutar('respaldar', ["--carpeta={$this->carpeta}", '--dias=30']);

        self::assertSame(0, $resultado['codigo'], $resultado['errores']);
        self::assertStringContainsString('Respaldo hecho: ' . $this->carpeta . '/', $resultado['salida']);
        self::assertSame('', $resultado['errores']);
        self::assertCount(1, $this->archivos());
    }

    public function testElComandoUsaLaCarpetaDeLaVariableDeEntorno(): void
    {
        $resultado = Comando::ejecutar('respaldar', [], ['RESPALDOS_CARPETA' => $this->carpeta]);

        self::assertSame(0, $resultado['codigo'], $resultado['errores']);
        self::assertCount(1, $this->archivos());
    }

    public function testMasRecienteDevuelveElUltimoRespaldoDeEstaBaseSinTocarLaCarpeta(): void
    {
        $base = self::conexion()['nombre'];
        self::assertNull($this->respaldo()->masReciente(), 'sin carpeta no hay respaldo');
        self::assertDirectoryDoesNotExist($this->carpeta, 'mirar no crea la carpeta');

        $this->dejar($this->nombre($base, '2026-10-12 03:00:00'));
        $nuevo = $this->dejar($this->nombre($base, '2026-10-13 03:00:00'), 'abcdef');
        $this->dejar($this->nombre('otra_base', '2026-10-14 03:00:00'));
        $this->dejar($this->nombre($base, '2026-10-14 03:00:00') . '.parcial');
        $this->dejar('notas.txt');
        // La fecha del archivo no cuenta: el momento sale del nombre, y una copia puede tener una fecha cualquiera.
        touch($nuevo, strtotime('2020-01-01 00:00:00 UTC'));

        $respaldo = $this->respaldo()->masReciente();

        self::assertNotNull($respaldo);
        self::assertSame(basename($nuevo), $respaldo['nombre']);
        self::assertSame(6, $respaldo['bytes']);
        self::assertSame('2026-10-13 03:00:00', $respaldo['momento']->format('Y-m-d H:i:s'));
    }

    public function testMasRecienteNoCuentaUnEnlace(): void
    {
        $base = self::conexion()['nombre'];
        $this->dejar($this->nombre($base, '2026-10-12 03:00:00'));
        $objetivo = $this->dejar('objetivo-externo');
        symlink($objetivo, $this->carpeta . '/' . $this->nombre($base, '2026-10-13 03:00:00'));

        $respaldo = $this->respaldo()->masReciente();

        self::assertNotNull($respaldo);
        self::assertSame($this->nombre($base, '2026-10-12 03:00:00'), $respaldo['nombre'], 'un enlace no es un respaldo');
    }

    public function testElComandoAvisaPorLaSalidaDeErroresDeUnRespaldoMuyChico(): void
    {
        $anterior = $this->dejar($this->nombre(self::conexion()['nombre'], '2026-10-13 03:00:00'));
        $f = fopen($anterior, 'r+');
        self::assertNotFalse($f);
        ftruncate($f, 500_000_000);
        fclose($f);

        $resultado = Comando::ejecutar('respaldar', ["--carpeta={$this->carpeta}"]);

        self::assertSame(0, $resultado['codigo'], 'el respaldo salio bien: avisa pero no falla');
        self::assertStringContainsString('Pide atención', $resultado['errores']);
    }

    public function testElComandoTerminaConUnoSiFallaYNoMuestraLaClave(): void
    {
        $resultado = Comando::ejecutar('respaldar', ["--carpeta={$this->carpeta}"], ['DB_PASSWORD' => 'una-clave-incorrecta-98765']);

        self::assertSame(1, $resultado['codigo']);
        self::assertStringContainsString('Error: pg_dump terminó con el código', $resultado['errores']);
        self::assertStringNotContainsString('una-clave-incorrecta-98765', $resultado['errores'] . $resultado['salida']);
        self::assertSame('', $resultado['salida']);
        self::assertSame([], $this->archivos());
    }

    public function testElComandoRechazaArgumentosMalos(): void
    {
        foreach ([['--dias=0'], ['--dias=abc'], ['--dias=-5'], ['--rapido'], ['--carpeta=']] as $argumentos) {
            $resultado = Comando::ejecutar('respaldar', $argumentos);

            self::assertSame(2, $resultado['codigo'], implode(' ', $argumentos));
            self::assertStringContainsString('Uso:', $resultado['errores'], implode(' ', $argumentos));
        }

        $ayuda = Comando::ejecutar('respaldar', ['--ayuda']);
        self::assertSame(0, $ayuda['codigo']);
        self::assertStringContainsString('--carpeta', $ayuda['salida']);
    }
}

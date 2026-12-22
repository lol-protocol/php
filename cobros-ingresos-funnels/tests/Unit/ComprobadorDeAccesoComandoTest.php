<?php

declare(strict_types=1);

namespace App\Tests\Unit;

/**
 * El comando bin/comprobar_acceso.php corrido en otro proceso contra el panel de prueba; ver ComprobadorDeAccesoTest.
 */
final class ComprobadorDeAccesoComandoTest extends PanelDePruebaTestCase
{
    // ---- el comando ----

    /**
     * @param list<string> $argumentos
     * @return array{codigo: int, salida: string, errores: string}
     */
    private static function ejecutar(array $argumentos = []): array
    {
        $raiz = dirname(__DIR__, 2);
        $proceso = proc_open(
            [PHP_BINARY, $raiz . '/bin/comprobar_acceso.php', ...$argumentos],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tuberias,
            $raiz
        );
        self::assertIsResource($proceso);
        $salida = (string) stream_get_contents($tuberias[1]);
        $errores = (string) stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);

        return ['codigo' => proc_close($proceso), 'salida' => $salida, 'errores' => $errores];
    }

    public function testElComandoTerminaConCeroSiElPanelEstaProtegido(): void
    {
        $resultado = self::ejecutar([self::$base . '/cerrado']);

        self::assertSame(0, $resultado['codigo']);
        self::assertStringContainsString('PROTEGIDO', $resultado['salida']);
        self::assertSame('', $resultado['errores']);
    }

    public function testElComandoTerminaConUnoSiElPanelEstaAbiertoYDiceCualesPantallas(): void
    {
        $resultado = self::ejecutar([self::$base . '/mixto']);

        self::assertSame(1, $resultado['codigo']);
        self::assertMatchesRegularExpression('/abierto\s+200\s+\/\?page=clientes/', $resultado['salida']);
        self::assertMatchesRegularExpression('/protegido\s+401\s+\/\s/', $resultado['salida']);
        self::assertStringContainsString('ABIERTO', $resultado['errores']);
    }

    public function testElComandoTerminaConDosSiNoPuedeAfirmarNada(): void
    {
        $resultado = self::ejecutar([self::$base . '/redirige']);

        self::assertSame(2, $resultado['codigo']);
        self::assertStringContainsString('INCONCLUSO', $resultado['errores']);
        self::assertStringContainsString('redirige a https://panel.ejemplo.com/', $resultado['salida']);
    }

    public function testElComandoPideLaDireccionYRechazaLoQueNoLoEs(): void
    {
        $sin = self::ejecutar();
        self::assertSame(2, $sin['codigo']);
        self::assertStringContainsString('Uso:', $sin['errores']);

        $mala = self::ejecutar(['ftp://panel.ejemplo.com']);
        self::assertSame(2, $mala['codigo']);
        self::assertStringContainsString('http://', $mala['errores']);

        $desconocida = self::ejecutar(['--rapido']);
        self::assertSame(2, $desconocida['codigo']);

        $ayuda = self::ejecutar(['--ayuda']);
        self::assertSame(0, $ayuda['codigo']);
        self::assertStringContainsString('Uso:', $ayuda['salida']);
    }
}

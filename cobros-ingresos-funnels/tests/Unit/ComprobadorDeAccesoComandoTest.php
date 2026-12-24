<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Tests\Apoyo\Comando;

/**
 * El comando bin/comprobar_acceso.php corrido en otro proceso contra el panel de prueba; ver ComprobadorDeAccesoTest.
 */
final class ComprobadorDeAccesoComandoTest extends PanelDePruebaTestCase
{
    // ---- el comando ----

    public function testElComandoTerminaConCeroSiElPanelEstaProtegido(): void
    {
        $resultado = Comando::ejecutar('comprobar_acceso', [self::$base . '/cerrado']);

        self::assertSame(0, $resultado['codigo']);
        self::assertStringContainsString('PROTEGIDO', $resultado['salida']);
        self::assertSame('', $resultado['errores']);
    }

    public function testElComandoTerminaConUnoSiElPanelEstaAbiertoYDiceCualesPantallas(): void
    {
        $resultado = Comando::ejecutar('comprobar_acceso', [self::$base . '/mixto']);

        self::assertSame(1, $resultado['codigo']);
        self::assertMatchesRegularExpression('/abierto\s+200\s+\/\?page=clientes/', $resultado['salida']);
        self::assertMatchesRegularExpression('/protegido\s+401\s+\/\s/', $resultado['salida']);
        self::assertStringContainsString('ABIERTO', $resultado['errores']);
    }

    public function testElComandoTerminaConDosSiNoPuedeAfirmarNada(): void
    {
        $resultado = Comando::ejecutar('comprobar_acceso', [self::$base . '/redirige']);

        self::assertSame(2, $resultado['codigo']);
        self::assertStringContainsString('INCONCLUSO', $resultado['errores']);
        self::assertStringContainsString('redirige a https://panel.ejemplo.com/', $resultado['salida']);
    }

    public function testElComandoPideLaDireccionYRechazaLoQueNoLoEs(): void
    {
        $sin = Comando::ejecutar('comprobar_acceso');
        self::assertSame(2, $sin['codigo']);
        self::assertStringContainsString('Uso:', $sin['errores']);

        $mala = Comando::ejecutar('comprobar_acceso', ['ftp://panel.ejemplo.com']);
        self::assertSame(2, $mala['codigo']);
        self::assertStringContainsString('http://', $mala['errores']);

        $desconocida = Comando::ejecutar('comprobar_acceso', ['--rapido']);
        self::assertSame(2, $desconocida['codigo']);

        $ayuda = Comando::ejecutar('comprobar_acceso', ['--ayuda']);
        self::assertSame(0, $ayuda['codigo']);
        self::assertStringContainsString('Uso:', $ayuda['salida']);
    }
}

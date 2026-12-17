<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Las celdas de boleta y de pago que comparten el listado y la ficha del cliente (views/_celdas_de_*.php).
 * Se vigilan aqui, con filas armadas a mano, porque son lo que las dos pantallas muestran de cada fila.
 */
final class CeldasDeVistaTest extends TestCase
{
    /** @param array<string, mixed> $b */
    private static function celdasDeBoleta(array $b): string
    {
        ob_start();
        include dirname(__DIR__, 2) . '/views/_celdas_de_boleta.php';

        return (string) ob_get_clean();
    }

    /** @param array<string, mixed> $p */
    private static function celdasDePago(array $p): string
    {
        ob_start();
        include dirname(__DIR__, 2) . '/views/_celdas_de_pago.php';

        return (string) ob_get_clean();
    }

    /** @return list<string> el contenido de cada <td>, sin etiquetas internas */
    private static function textos(string $html): array
    {
        preg_match_all('~<td[^>]*>(.*?)</td>~s', $html, $m);

        return array_map(static fn (string $c): string => trim(strip_tags($c)), $m[1]);
    }

    public function testLaBoletaMuestraConceptoFechasMontoSaldoYEstadoEnEseOrden(): void
    {
        $html = self::celdasDeBoleta([
            'concepto' => 'Curso <b>& más',
            'fecha_emision' => '2026-01-05',
            'fecha_vencimiento' => '2026-02-05',
            'monto' => '1500.00',
            'saldo' => '400.00',
            'moneda_codigo' => 'USD',
            'estado' => 'parcial',
        ]);

        self::assertSame(
            ['Curso <b>& más', '2026-01-05', '2026-02-05', '$1,500.00 USD', '$400.00 USD', 'Parcial'],
            array_map('html_entity_decode', self::textos($html))
        );
        self::assertStringContainsString('Curso &lt;b&gt;&amp; más', $html, 'el concepto sale escapado');
        self::assertStringContainsString('<span class="badge parcial">', $html);
        self::assertSame(2, substr_count($html, '<td class="num">'), 'monto y saldo van alineados como numeros');
    }

    public function testElPagoMuestraFechaMetodoOrigenYMonto(): void
    {
        $conBoleta = self::celdasDePago([
            'fecha_pago' => '2026-01-20', 'metodo' => 'tarjeta', 'boleta_id' => 7, 'monto' => '250.00', 'moneda_codigo' => 'USD',
        ]);
        self::assertSame(['2026-01-20', 'Tarjeta', 'Boleta #7', '$250.00 USD'], self::textos($conBoleta));

        $anticipo = self::celdasDePago([
            'fecha_pago' => '2026-01-21', 'metodo' => 'transferencia', 'boleta_id' => null, 'monto' => '10.00', 'moneda_codigo' => 'USD',
        ]);
        self::assertSame('Anticipo', self::textos($anticipo)[2], 'sin boleta es un anticipo');
        self::assertSame(1, substr_count($anticipo, '<td class="num">'));
    }
}

<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Seguridad\RateLimiter\Ventana;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Un archivo de cuentas a medio escribir o ajeno cuenta como vacío: ni un 500 ni un cliente bloqueado. */
final class VentanaTest extends TestCase
{
    /** @return array<string, array{0: string}> */
    public static function contenidos(): array
    {
        return ['vacío' => [''], 'cortado' => ['[1700000000,17'], 'un número' => ['5'], 'texto' => ['"x"'], 'lista ajena' => ['["a",null,[1]]']];
    }

    #[DataProvider('contenidos')]
    public function testUnArchivoIlegibleCuentaComoVacio(string $contenido): void
    {
        $archivo = (string)tempnam(sys_get_temp_dir(), 'ventana-');
        file_put_contents($archivo, $contenido);

        try {
            $this->assertNull(Ventana::intentar($archivo, 1, 60, 1_700_000_000), 'hay cupo');
            $this->assertSame('[1700000000]', file_get_contents($archivo), 'y la cuenta empieza de nuevo');
            $this->assertSame(60, Ventana::intentar($archivo, 1, 60, 1_700_000_000), 'el siguiente ya no cabe');
        } finally {
            unlink($archivo);
        }
    }
}

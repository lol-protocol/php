<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Cli\Consola;
use PHPUnit\Framework\TestCase;

/** `Consola` escribe en STDERR y termina el proceso: se prueba en un proceso aparte, con su salida y su código. */
final class ConsolaTest extends TestCase
{
    public function testErrorWritesToStderrAndReturnsTheCode(): void
    {
        [$codigo, $salida, $error] = $this->correr('exit(\App\Cli\Consola::error("mal\n") + 10 * \App\Cli\Consola::error("peor\n", 4));');

        $this->assertSame(41, $codigo, 'FALLO (1) por omisión, y el código que se pida');
        $this->assertSame('', $salida);
        $this->assertSame("mal\npeor\n", $error);
    }

    public function testSalirEndsTheScriptWithItsCode(): void
    {
        [$codigo, , $error] = $this->correr('\App\Cli\Consola::salir("uso\n", \App\Cli\Consola::USO); echo "no llega";');

        $this->assertSame(2, $codigo);
        $this->assertSame("uso\n", $error);
    }

    public function testOUsoGivesTheObjectBackOrExitsWithTheUsageText(): void
    {
        [$codigo, $salida] = $this->correr('echo get_class(\App\Cli\Consola::oUso(new ArrayObject()));');
        $this->assertSame([0, 'ArrayObject'], [$codigo, $salida]);

        [$codigo, $salida, $error] = $this->correr('\App\Cli\Consola::oUso("Uso: x\n"); echo "no llega";');
        $this->assertSame([2, '', "Uso: x\n"], [$codigo, $salida, $error]);
    }

    public function testBaseNoListaSaysWhatCouldNotBeRead(): void
    {
        [$codigo, , $error] = $this->correr('\App\Cli\Consola::baseNoLista("las solicitudes");');

        $this->assertSame(2, $codigo);
        $this->assertSame("No se pudo leer las solicitudes (¿falta correr bin/migrate.php genealogy?).\n", $error);
    }

    /** @return array{0: int, 1: string, 2: string} código, salida y error */
    private function correr(string $codigo): array
    {
        $raiz = dirname(__DIR__, 3);
        $proceso = proc_open([PHP_BINARY, '-r', "require '{$raiz}/vendor/autoload.php'; {$codigo}"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['PATH' => (string)getenv('PATH')]);
        $this->assertIsResource($proceso);
        $salida = (string)stream_get_contents($pipes[1]);
        $error = (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($proceso), $salida, $error];
    }

    public function testUnoYVariosTienenSuFrase(): void
    {
        $this->assertSame('Llegó 1 pedido', Consola::cuantos(1, 'Llegó %d pedido', 'Llegaron %d pedidos'));
        $this->assertSame('Llegaron 2 pedidos', Consola::cuantos(2, 'Llegó %d pedido', 'Llegaron %d pedidos'));
        $this->assertSame('Llegaron 0 pedidos', Consola::cuantos(0, 'Llegó %d pedido', 'Llegaron %d pedidos'));
    }
}

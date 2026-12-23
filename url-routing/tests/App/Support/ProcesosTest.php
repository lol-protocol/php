<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Operacion\Copias\Procesos;
use PHPUnit\Framework\TestCase;

final class ProcesosTest extends TestCase
{
    public function testDevuelveElCodigoLoQueFueASalidaYLoQueFueAError(): void
    {
        $this->assertSame([3, 'mal', "bien\n"], Procesos::correr([PHP_BINARY, '-r', 'echo "bien\n"; fwrite(STDERR, "mal\n"); exit(3);'], Procesos::entorno()));
    }

    /** Con dos tuberías leídas una tras otra, más de 64 KB de errores con la salida abierta dejaban a los dos esperando. */
    public function testMuchosErroresAntesDeLaSalidaNoLoDejanColgado(): void
    {
        $codigo = 'fwrite(STDERR, str_repeat("x", 300000)); echo "fin";';
        [$salio, $error, $salida] = Procesos::correr(['timeout', '10', PHP_BINARY, '-r', $codigo], Procesos::entorno());

        $this->assertSame([0, 300000, 'fin'], [$salio, strlen($error), $salida]);
    }

    public function testUnaLineaPasaPorElShellConElEntornoDeEsteProceso(): void
    {
        putenv('PRUEBA_PROCESOS=si');
        try {
            $this->assertSame([0, '', "si\n"], Procesos::correr('echo "$PRUEBA_PROCESOS"', null));
        } finally {
            putenv('PRUEBA_PROCESOS');
        }
    }
}

<?php

namespace MarcalibrosApp\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** public/index.php cuando la aplicación no se puede ni armar: la persona ve un aviso, no un error de PHP. */
final class PuntoDeEntradaTest extends TestCase
{
    /** @return array<string, array{array<string, string>}> */
    public static function brokenEnvironments(): array
    {
        return [
            'un ajuste inválido' => [['MARCALIBROS_RETENTION_DAYS' => 'muchos']],
            'sin catálogo' => [['MARCALIBROS_PROJECT_ROOT' => '/no/existe']],
            'interruptores ilegibles' => [['MARCALIBROS_INTERRUPTORES' => '/no/existe']],
        ];
    }

    /** @param array<string, string> $env */
    #[DataProvider('brokenEnvironments')]
    public function testABrokenStartShowsOnlyANotice(array $env): void
    {
        $process = proc_open(
            [PHP_BINARY, '-d', 'display_errors=1', '-d', 'log_errors=1', '-d', 'error_log=', dirname(__DIR__) . '/public/index.php'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            $env + getenv(),
        );
        $this->assertNotFalse($process);
        $output = stream_get_contents($pipes[1]);
        $log = stream_get_contents($pipes[2]);
        proc_close($process);

        $this->assertSame('No disponible por ahora.', $output);
        $this->assertStringContainsString('marcalibros: no se pudo iniciar', (string) $log);
    }
}

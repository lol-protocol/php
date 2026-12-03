<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * deploy/cobros.cron se copia tal cual a un servidor: un comando que no existe, o una linea mal armada, no se nota hasta que cron falla
 * en silencio. Estas pruebas leen el archivo y comprueban que cada linea es cron valido, que apunta a un script de bin/ que existe y que
 * estan los cuatro que el README y la guia de despliegue nombran.
 */
final class CronTest extends TestCase
{
    private const ARCHIVO = __DIR__ . '/../../deploy/cobros.cron';

    /** Los cuatro comandos que tiene que traer, por nombre de script. */
    private const COMANDOS = ['actualizar_tasas', 'respaldar', 'purgar_anonimizados', 'estado'];

    /** @return list<string> las lineas que programan algo (ni comentarios ni variables ni vacias) */
    private static function lineas(): array
    {
        $texto = file_get_contents(self::ARCHIVO);
        self::assertIsString($texto, 'deploy/cobros.cron no se pudo leer');

        return array_values(array_filter(
            array_map('trim', explode("\n", $texto)),
            static fn (string $l): bool => $l !== '' && $l[0] !== '#' && preg_match('/^[A-Z_]+=/', $l) !== 1
        ));
    }

    public function testTraeLosCuatroComandosYNingunOtro(): void
    {
        $scripts = [];
        foreach (self::lineas() as $linea) {
            if (preg_match('~php bin/([a-z_]+)\.php~', $linea, $m) !== 1) {
                self::fail("no llama a un script de bin/: {$linea}");
            }
            $scripts[] = $m[1];
        }

        sort($scripts);
        $esperados = self::COMANDOS;
        sort($esperados);
        self::assertSame($esperados, $scripts);
    }

    public function testCadaLineaTieneCincoCamposDeCronValidos(): void
    {
        foreach (self::lineas() as $linea) {
            $campos = preg_split('/\s+/', $linea, 6);
            self::assertIsArray($campos);
            self::assertCount(6, $campos, "faltan campos: {$linea}");
            [$minuto, $hora, $dia, $mes, $semana] = $campos;
            self::assertMatchesRegularExpression('/^([0-5]?\d)$/', $minuto, "minuto: {$linea}");
            self::assertMatchesRegularExpression('/^([01]?\d|2[0-3])$/', $hora, "hora: {$linea}");
            self::assertSame(['*', '*', '*'], [$dia, $mes, $semana], "una vez por dia: {$linea}");
        }
    }

    public function testCadaScriptExisteYEsUnoDeLosDelProyecto(): void
    {
        foreach (self::COMANDOS as $script) {
            self::assertFileExists(__DIR__ . "/../../bin/{$script}.php");
        }
    }

    public function testLasHorasNoSePisan(): void
    {
        $horas = [];
        foreach (self::lineas() as $linea) {
            $campos = preg_split('/\s+/', $linea, 6);
            self::assertIsArray($campos);
            $horas[] = $campos[1] . ':' . $campos[0];
        }

        self::assertSame($horas, array_unique($horas), 'dos comandos a la misma hora y minuto');
    }

    public function testElRespaldoYLaAlarmaMiranLaMismaCarpeta(): void
    {
        $carpetas = [];
        foreach (self::lineas() as $linea) {
            if (preg_match('~bin/(respaldar|estado)\.php --carpeta=(\S+?)[ )]~', $linea . ' ', $m) === 1) {
                $carpetas[$m[1]] = $m[2];
            }
        }

        self::assertSame(['respaldar', 'estado'], array_keys($carpetas), 'los dos tienen que decir la carpeta');
        self::assertSame(
            $carpetas['respaldar'] ?? null,
            $carpetas['estado'] ?? null,
            'la alarma mira otra carpeta que la que se respalda'
        );
    }

    public function testSoloLaAlarmaImprimeYLasOtrasCallan(): void
    {
        foreach (self::lineas() as $linea) {
            if (str_contains($linea, 'bin/estado.php')) {
                self::assertStringNotContainsString('>/dev/null', $linea, 'la alarma tiene que poder imprimir');
                self::assertStringContainsString('|| echo', $linea);
            } else {
                self::assertStringContainsString('>/dev/null', $linea, "tiene que callar salvo que falle: {$linea}");
            }
        }
    }
}

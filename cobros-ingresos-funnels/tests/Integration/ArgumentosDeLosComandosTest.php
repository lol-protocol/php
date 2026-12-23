<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Un comando no corre si no entiende sus argumentos: antes "--ayuda", "--simular" o una errata se ignoraban y purgar,
 * migrar o recrear corrian igual (y pagos_futuros, que solo lee, contestaba como si nada).
 */
final class ArgumentosDeLosComandosTest extends TestCase
{
    /** @return iterable<string, array{string, list<string>}> */
    public static function rechazados(): iterable
    {
        yield 'purgar con --simular' => ['purgar_anonimizados', ['--simular']];
        yield 'migrar con una errata' => ['migrar', ['--basline']];
        yield 'migrar con la bandera repetida' => ['migrar', ['--baseline', '--baseline']];
        yield 'recrear con un argumento' => ['recrear_con_datos_de_ejemplo', ['--simular']];
        yield 'pagos futuros con un argumento' => ['pagos_futuros', ['--corregir']];
        yield 'tasas con el archivo vacio' => ['actualizar_tasas', ['--archivo=']];
        yield 'tasas con un valor en una bandera' => ['actualizar_tasas', ['--forzar=no']];
    }

    /** @param list<string> $argumentos */
    #[DataProvider('rechazados')]
    public function testLoQueNoSeEntiendeTerminaConDosSinHacerNada(string $comando, array $argumentos): void
    {
        [$codigo, $salida, $errores] = $this->correr($comando, $argumentos);

        self::assertSame(2, $codigo, $salida . $errores);
        self::assertSame('', $salida);
        self::assertStringContainsString('Uso:', $errores);
    }

    /** @return iterable<string, array{string}> */
    public static function comandos(): iterable
    {
        foreach (['purgar_anonimizados', 'migrar', 'recrear_con_datos_de_ejemplo', 'pagos_futuros'] as $comando) {
            yield $comando => [$comando];
        }
    }

    #[DataProvider('comandos')]
    public function testAyudaExplicaElUsoSinHacerNada(string $comando): void
    {
        [$codigo, $salida] = $this->correr($comando, ['--ayuda']);

        self::assertSame(0, $codigo);
        self::assertStringStartsWith('Uso:', $salida);
        self::assertStringContainsString("php bin/{$comando}.php", $salida);
    }

    /**
     * El "recrear" corre sin APP_ENV=dev: si el argumento no se rechazara, igual se negaria a borrar la base.
     *
     * @param list<string> $argumentos
     * @return array{int, string, string}
     */
    private function correr(string $comando, array $argumentos): array
    {
        $entorno = getenv();
        if ($comando === 'recrear_con_datos_de_ejemplo') {
            $entorno['APP_ENV'] = 'production';
            $entorno += ['DB_NAME' => 'no_existe', 'DB_USER' => 'nadie', 'DB_PASSWORD' => 'x'];
        }
        $raiz = dirname(__DIR__, 2);
        $proceso = proc_open([PHP_BINARY, "{$raiz}/bin/{$comando}.php", ...$argumentos], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias, $raiz, $entorno);
        self::assertIsResource($proceso);
        $salida = (string) stream_get_contents($tuberias[1]);
        $errores = (string) stream_get_contents($tuberias[2]);

        return [proc_close($proceso), $salida, $errores];
    }
}

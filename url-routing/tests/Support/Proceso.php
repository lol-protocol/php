<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\Assert;

/** Un proceso de verdad, con solo el entorno que se le da: lo usan los comandos de bin/ y los pedidos a public/index.php. */
final class Proceso
{
    /**
     * @param list<string> $comando
     * @param array<string, string> $entorno lo que el proceso ve, además de PATH
     * @return array{0: int, 1: string, 2: string} código de salida, stdout, stderr
     */
    public static function correr(array $comando, array $entorno): array
    {
        $proceso = proc_open($comando, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $entorno + ['PATH' => (string)getenv('PATH')]);
        Assert::assertIsResource($proceso);
        $salida = (string)stream_get_contents($pipes[1]);
        $error = (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($proceso), $salida, $error];
    }

    /**
     * Un pedido al sitio (tests/Support/request.php), que falla si PHP avisó de algo.
     *
     * @param list<string> $argumentos sitio, dirección, método, cuerpo, sesión y autorización
     * @param array<string, string> $entorno
     * @return array{int, string, string} [estado, cuerpo, id de la sesión]
     */
    public static function pedido(array $argumentos, array $entorno): array
    {
        $uri = $argumentos[1];
        [, $cuerpo, $error] = self::correr([PHP_BINARY, '-d', 'display_errors=stderr', __DIR__ . '/request.php', ...$argumentos], $entorno);

        Assert::assertMatchesRegularExpression('/STATUS:\d{3}$/', $error, "No status for {$uri}; stderr: {$error}");
        Assert::assertStringNotContainsString('Warning', $error, "PHP warning on {$uri}: {$error}");
        Assert::assertStringNotContainsString('Deprecated', $error, "PHP deprecation on {$uri}: {$error}");
        preg_match('/^SESSION:(.*)$/m', $error, $sesion);

        return [(int)substr($error, -3), $cuerpo, $sesion[1] ?? ''];
    }
}

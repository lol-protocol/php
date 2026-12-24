<?php

declare(strict_types=1);

namespace App\Tests\Apoyo;

use RuntimeException;

/** Corre un comando de bin/ de verdad, en otro proceso y desde la raiz del proyecto, como lo hace cron. */
final class Comando
{
    /**
     * @param string $nombre el archivo de bin/, sin el .php
     * @param list<string> $argumentos
     * @param array<string, string> $entorno variables que se suman a las del proceso actual
     * @return array{codigo: int, salida: string, errores: string}
     */
    public static function ejecutar(string $nombre, array $argumentos = [], array $entorno = []): array
    {
        $raiz = dirname(__DIR__, 2);
        $proceso = proc_open(
            [PHP_BINARY, "{$raiz}/bin/{$nombre}.php", ...$argumentos],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tuberias,
            $raiz,
            array_merge(getenv(), $entorno)
        );
        if ($proceso === false) {
            throw new RuntimeException("No se pudo lanzar bin/{$nombre}.php.");
        }
        $salida = (string) stream_get_contents($tuberias[1]);
        $errores = (string) stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);

        return ['codigo' => proc_close($proceso), 'salida' => $salida, 'errores' => $errores];
    }
}

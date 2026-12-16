<?php

declare(strict_types=1);

use PortadasSvg\Cli\Cli;

/** La línea de comandos y sus avisos, para probarla sin lanzar procesos. */

/**
 * Corre el CLI con estos argumentos y devuelve el código de salida, lo impreso y los errores. Un aviso
 * de PHP se vuelve excepción, para que no se cuele sin que lo vea la prueba.
 *
 * @param list<string> $argumentos
 * @return array{int, string, string}
 */
function correrCli(array $argumentos): array
{
    $salida = '';
    $errores = '';
    set_error_handler(static function (int $nivel, string $mensaje): bool {
        // Un aviso silenciado con @ es uno que el código ya maneja por su cuenta: no es una sorpresa.
        if ((error_reporting() & $nivel) === 0) {
            return false;
        }
        throw new ErrorException($mensaje);
    });
    try {
        $codigo = Cli::ejecutar(
            $argumentos,
            dirname(__DIR__),
            static function (string $texto) use (&$salida): void {
                $salida .= $texto;
            },
            static function (string $texto) use (&$errores): void {
                $errores .= $texto;
            },
        );
    } finally {
        restore_error_handler();
    }

    return [$codigo, $salida, $errores];
}

/** Un `$aviso` para `Lista::leer` que no hace nada, cuando la prueba no mira los avisos. */
function sinAvisos(): Closure
{
    return static function (string $mensaje): void {
    };
}

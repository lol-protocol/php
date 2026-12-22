<?php

declare(strict_types=1);

use PortadasSvg\Cli\Opciones;
use PortadasSvg\Cli\UsoIncorrecto;

/** Los mensajes de uso de las opciones del CLI. */

/**
 * El mensaje con que Opciones rechaza estos argumentos, o '' si los acepta.
 *
 * @param list<string> $argumentos
 */
function mensajeDeUso(array $argumentos): string
{
    try {
        Opciones::desdeArgumentos($argumentos, '/raiz');
    } catch (UsoIncorrecto $error) {
        return $error->getMessage();
    }

    return '';
}

<?php

declare(strict_types=1);

use PortadasSvg\Texto\OrdenVisual;

/** El orden visual del texto de derecha a izquierda. */

/**
 * El orden de lectura de estos trozos, con dos palabras de derecha a izquierda («אב» y «גד») entre las conocidas.
 *
 * @param list<string> $trozos
 * @return list<string>
 */
function ordenVisualDe(array $trozos): array
{
    return OrdenVisual::ordenar($trozos, ['אב' => [1, true, []], 'גד' => [1, true, []]]);
}

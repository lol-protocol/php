<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

use LolProtocol\Interruptores\Interruptores;

/**
 * Botón on/off de una ref, con su motivo si no se puede cambiar ahora.
 *
 * @param array<string, bool> $propios el interruptor propio de cada ref (Interruptores::interruptores())
 */
function boton(Interruptores $interruptores, array $propios, string $ref, string $csrf, bool $puedeCambiar): string
{
    $on = $propios[$ref];
    $motivo = $puedeCambiar
        ? (string) $interruptores->motivoParaNoCambiar($ref, !$on)
        : 'Solo lectura: tu rol no cambia interruptores.';

    $boton = '<button type="submit" class="sw' . ($on ? ' on' : '') . '"' . ($motivo !== '' ? ' disabled' : '')
        . ' title="' . escapar($motivo) . '">' . ($on ? 'Encendido' : 'Apagado') . '</button>';
    $html = formulario('cambiar', $csrf, ['ref' => $ref, 'valor' => $on ? '0' : '1'], $boton);
    if ($motivo !== '' && $puedeCambiar) {
        $html .= '<div class="dep">' . escapar($motivo) . '</div>';
    }
    return $html;
}

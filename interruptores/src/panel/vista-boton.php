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
    $motivo = '';
    if (!$puedeCambiar) {
        $motivo = 'Solo lectura: tu rol no cambia interruptores.';
    } elseif (!$on) {
        $faltan = $interruptores->faltanParaEncender($ref);
        $motivo = $faltan !== [] ? 'Necesita encendido: ' . implode(', ', $faltan) : '';
    } elseif ($on) {
        $dep = $interruptores->dependientesActivos($ref);
        $motivo = $dep !== [] ? 'Otras la necesitan: ' . implode(', ', $dep) : '';
    }

    $html = '<form class="boton" method="post" action="index.php">';
    $html .= '<input type="hidden" name="accion" value="cambiar">';
    $html .= '<input type="hidden" name="csrf" value="' . escapar($csrf) . '">';
    $html .= '<input type="hidden" name="ref" value="' . escapar($ref) . '">';
    $html .= '<input type="hidden" name="valor" value="' . ($on ? '0' : '1') . '">';
    $html .= '<button type="submit" class="sw' . ($on ? ' on' : '') . '"' . ($motivo !== '' ? ' disabled' : '')
        . ' title="' . escapar($motivo) . '">' . ($on ? 'Encendido' : 'Apagado') . '</button>';
    $html .= '</form>';
    if ($motivo !== '' && $puedeCambiar) {
        $html .= '<div class="dep">' . escapar($motivo) . '</div>';
    }
    return $html;
}

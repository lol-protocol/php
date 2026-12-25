<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

/**
 * Los campos ocultos que lleva todo formulario del panel: la acción, el token CSRF y lo que la acción necesite.
 *
 * @param array<string, string> $campos
 */
function camposOcultos(string $accion, string $csrf, array $campos = []): string
{
    $html = '';
    foreach (['accion' => $accion, 'csrf' => $csrf] + $campos as $nombre => $valor) {
        $html .= '<input type="hidden" name="' . escapar($nombre) . '" value="' . escapar($valor) . '">';
    }
    return $html;
}

/**
 * Un formulario completo. $contenido es HTML ya escapado (los botones).
 *
 * @param array<string, string> $campos
 */
function formulario(string $accion, string $csrf, array $campos, string $contenido, string $clase = 'boton'): string
{
    return '<form' . ($clase !== '' ? ' class="' . $clase . '"' : '') . ' method="post" action="index.php">'
        . camposOcultos($accion, $csrf, $campos) . $contenido . '</form>';
}

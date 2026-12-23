<?php

declare(strict_types=1);

/* La barra de secciones de una página, y de dónde salen sus direcciones. */

/**
 * La barra de secciones de una página (Ficha, Miembros…), con la actual marcada.
 *
 * @param string $etiqueta el nombre de la barra para un lector de pantalla
 * @param array<int, string> $nombres código de la acción => nombre; 0 es la página principal
 * @param callable(int): string $url la dirección de cada código
 * @param 'page'|'step' $marca lo que anuncia aria-current: una página, o un paso de un proceso
 */
function secciones(string $etiqueta, array $nombres, int $activa, callable $url, string $marca = 'page'): string
{
    $html = '<nav class="acciones" aria-label="' . esc($etiqueta) . "\">\n";
    foreach ($nombres as $codigo => $nombre) {
        $actual = $codigo === $activa ? ' aria-current="' . $marca . '"' : '';
        $html .= '    <a href="' . esc($url($codigo)) . '"' . $actual . '>' . esc($nombre) . "</a>\n";
    }

    return $html . "</nav>\n";
}

/** La url() de secciones() para un recurso: su página (código 0) o una de sus acciones. */
function secciones_de(string $tipo, int|string $id): \Closure
{
    return static fn(int $codigo): string => $codigo === 0 ? enlace($tipo, $id) : accion($tipo, $id, $codigo);
}

/** La url() de secciones() para el área de la cuenta (/0/, /0/1/…). */
function secciones_de_cuenta(int $codigo): string
{
    return cuenta($codigo === 0 ? null : $codigo);
}

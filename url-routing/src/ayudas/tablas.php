<?php

declare(strict_types=1);

/* Las tablas de las páginas: su encabezado, sus filas y la frase que dice que no hay nada. */

/**
 * Una tabla con una fila por elemento de $filas, o $vacio si no hay ninguno. Va en un `.tabla`: si no cabe en la pantalla, se
 * desplaza ella y no la página.
 *
 * @template T of array<string, mixed>
 * @param array<int|string, string> $columnas los títulos; una columna con clase la lleva de valor: `['Artículo', 'Precio' => 'num']`
 * @param list<T> $filas
 * @param callable(T): list<string> $celdas cada fila => sus celdas, ya en HTML y en el orden de $columnas
 * @param string $pie las filas del pie, ya en HTML
 */
function tabla(array $columnas, array $filas, callable $celdas, string $vacio = '', string $pie = ''): string
{
    if ($filas === [] && $vacio !== '') {
        return '<p class="vacio">' . esc($vacio) . "</p>\n";
    }

    $clases = $titulos = [];
    foreach ($columnas as $titulo => $clase) {
        [$titulo, $clase] = is_int($titulo) ? [$clase, ''] : [$titulo, $clase];
        $clases[] = $clase === '' ? '' : ' class="' . esc($clase) . '"';
        $titulos[] = esc($titulo);
    }
    $fila = static fn(string $etiqueta, array $contenido): string => '<tr>' . implode('', array_map(
        static fn(string $clase, string $html): string => "<{$etiqueta}{$clase}>{$html}</{$etiqueta}>",
        $clases,
        $contenido
    )) . '</tr>';

    $html = "<div class=\"tabla\"><table>\n    <thead>" . $fila('th', $titulos) . "</thead>\n    <tbody>\n";
    foreach ($filas as $elemento) {
        $html .= '        ' . $fila('td', $celdas($elemento)) . "\n";
    }

    return $html . "    </tbody>\n" . ($pie === '' ? '' : "    <tfoot>{$pie}</tfoot>\n") . "</table></div>\n";
}

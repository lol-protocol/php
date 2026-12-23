<?php

declare(strict_types=1);

use App\Support\Dominio\Etiquetas;

/* Trozos de HTML que repetían las vistas: enlaces con su texto y listas. Escapan lo que reciben. */

/** Un enlace: la URL y el texto, sin escapar; sin texto, se lee la URL. */
function ancla(string $url, mixed $texto = null): string
{
    return '<a href="' . esc($url) . '">' . esc($texto ?? $url) . '</a>';
}

/** Un párrafo con el texto escapado, o '' si no hay texto (la descripción de casi todo es opcional). */
function parrafo(?string $texto): string
{
    return $texto === null ? '' : '<p>' . esc($texto) . "</p>\n";
}

/**
 * El nombre de una persona, tal como se lee: nombres y apellidos.
 *
 * @param array<string, mixed> $persona fila con nombres y apellidos
 */
function nombre_completo(array $persona): string
{
    return $persona['nombres'] . ' ' . $persona['apellidos'];
}

/**
 * El enlace a la página de una persona, con su nombre.
 *
 * @param array<string, mixed> $persona fila con id, nombres y apellidos
 */
function ancla_persona(array $persona): string
{
    return ancla(enlace('persona', $persona['id']), nombre_completo($persona));
}

/**
 * El enlace a un suceso, con el nombre de su tipo («Nacimiento»).
 *
 * @param array<string, mixed> $suceso fila con id y tipo
 */
function ancla_suceso(array $suceso): string
{
    return ancla(enlace('suceso', $suceso['id']), Etiquetas::suceso($suceso['tipo']));
}

/**
 * El cuadrito del color de un atributo, o '' si no es un color o su valor no es un código «#1F2A44».
 *
 * @param array<string, mixed> $atributo fila con tipo y valor
 */
function muestra_de_color(array $atributo): string
{
    return $atributo['tipo'] === 'color' && preg_match('/^#[0-9A-Fa-f]{6}\z/', (string)$atributo['valor']) === 1
        ? '<span class="muestra" style="background: ' . esc($atributo['valor']) . '"></span> ' : '';
}

/** El enlace a un lugar a partir de su ruta («mx/jal/gdl»); el texto es la ruta si no se da otro. */
function ancla_lugar(string $ruta, ?string $nombre = null): string
{
    return ancla(enlaceLugar(explode('/', $ruta)), $nombre ?? $ruta);
}

/**
 * Una lista de enlaces, o la frase que dice que no hay nada.
 *
 * @template T of array<string, mixed>
 * @param list<T> $filas
 * @param callable(T): array{string, string} $elemento cada fila => [el enlace, ya en HTML (ancla()); el detalle gris, en texto, '' si no hay]
 */
function lista_de_enlaces(array $filas, string $vacio, callable $elemento): string
{
    if ($filas === []) {
        return '<p class="vacio">' . esc($vacio) . "</p>\n";
    }

    $html = "<ul class=\"lista\">\n";
    foreach ($filas as $fila) {
        [$enlace, $detalle] = $elemento($fila);
        $html .= '    <li>' . $enlace . ($detalle === '' ? '' : ' <span class="meta">' . esc($detalle) . '</span>') . "</li>\n";
    }

    return $html . "</ul>\n";
}

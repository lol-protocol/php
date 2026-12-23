<?php

declare(strict_types=1);

use App\Support\Web\FormularioPublico;

/* Los campos que repiten los formularios. Escapan lo que reciben. */

/** El campo oculto que lleva la ficha de un formulario POST: `<?= campo_csrf() ?>` dentro de cada <form>. */
function campo_csrf(): string
{
    return campo_oculto('csrf_token', get_csrf_token());
}

/** Un campo que se envía sin mostrarse. */
function campo_oculto(string $nombre, mixed $valor): string
{
    return '<input type="hidden" name="' . esc($nombre) . '" value="' . esc($valor) . '">';
}

/**
 * El campo señuelo de un formulario público (ver FormularioPublico), fuera de la vista y de un lector de pantalla:
 * `<?= campo_trampa(t('retiro.trampa')) ?>`.
 */
function campo_trampa(string $etiqueta): string
{
    return '<div style="position:absolute;left:-10000px" aria-hidden="true">'
        . '<label>' . esc($etiqueta) . ' <input type="text" name="' . FormularioPublico::CAMPO_TRAMPA . '" tabindex="-1" autocomplete="off"></label>'
        . '</div>';
}

/**
 * El párrafo con el error de un campo, o '' si no tiene. Su id es el que nombra error_descrito_en().
 *
 * @param array<string, string> $errores campo => mensaje
 */
function error_de_campo(array $errores, string $campo): string
{
    return isset($errores[$campo])
        ? '<p class="meta" id="error-' . esc($campo) . '" role="alert">' . esc($errores[$campo]) . '</p>' : '';
}

/**
 * El atributo que une un campo con su error (para un lector de pantalla), o '' si no tiene.
 *
 * @param array<string, string> $errores campo => mensaje
 */
function error_descrito_en(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' aria-describedby="error-' . esc($campo) . '"' : '';
}

/**
 * Una pregunta de opción única: el <fieldset> con un botón por opción y, si lo hay, su error.
 *
 * @param array<string, string> $opciones valor => texto
 * @param array<string, string> $valores lo que se envió, campo => valor: deja marcada la que se eligió
 * @param array<string, string> $errores campo => mensaje
 */
function campo_opciones(string $campo, string $pregunta, array $opciones, array $valores, array $errores): string
{
    $html = "<fieldset>\n        <legend>" . esc($pregunta) . "</legend>\n";
    foreach ($opciones as $valor => $texto) {
        $html .= '        <p><label><input type="radio" name="' . esc($campo) . '" value="' . esc($valor) . '"'
            . ($valor === ($valores[$campo] ?? null) ? ' checked' : '') . ' required> ' . esc($texto) . "</label></p>\n";
    }

    return $html . '        ' . error_de_campo($errores, $campo) . "\n    </fieldset>\n";
}

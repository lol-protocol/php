<?php

declare(strict_types=1);

/**
 * El fragmento de «Adivina la categoría». Sin JavaScript sale coloreado y con la leyenda completa; con
 * web/juego.js las palabras empiezan en gris y se revelan al tocarlas, y la leyenda se va llenando.
 *
 * @param array<string, array<string, mixed>> $categorias
 * @param array<string, mixed> $frase
 */
function piezaDeJuego(array $categorias, array $frase): string
{
    $cuerpo = '';
    $vistas = [];
    foreach (piezasDeFrase($categorias, $frase['id'], $frase['texto'], $frase['palabras']) as $pieza) {
        if ($pieza['categoria'] === null) {
            $cuerpo .= htmlConSaltos($pieza['texto']);
            continue;
        }
        if ($pieza['codigo'] === 'PUNCT') {
            $cuerpo .= '<span class="jp">' . escaparHtml($pieza['texto']) . '</span>';
            continue;
        }
        $vistas[$pieza['codigo']] = true;
        $cuerpo .= '<span class="w jw" data-c="' . escaparHtml($pieza['codigo']) . '" data-g="' . escaparHtml($pieza['categoria']['grupo']) . '" data-nombre="' . escaparHtml($pieza['categoria']['nombre']) . '">' . escaparHtml($pieza['texto']) . '</span>';
    }
    $leyenda = '';
    foreach (array_keys($vistas) as $codigo) {
        $categoria = $categorias[$codigo];
        $leyenda .= '<li data-c="' . escaparHtml($codigo) . '"><span class="w jm" data-c="' . escaparHtml($codigo) . '" data-g="' . escaparHtml($categoria['grupo']) . '">Aa</span> ' . escaparHtml($categoria['nombre']) . "</li>\n";
    }
    return '<figure class="citas-pos citas-pos-juego" lang="' . escaparHtml($frase['lang']) . "\">\n"
        . "<p class=\"jayuda\" lang=\"es\" hidden>Toca cada palabra y descubre de qué color es.</p>\n"
        . "<blockquote><p>$cuerpo</p></blockquote>\n"
        . "<ul class=\"jleyenda\" lang=\"es\">\n$leyenda</ul>\n"
        . '<p class="jbar" lang="es" hidden><button type="button" data-accion="todas">Descubrir todas</button> '
        . '<button type="button" data-accion="ocultar">Volver a ocultar</button> '
        . "<span class=\"jestado\" role=\"status\" aria-live=\"polite\"></span></p>\n"
        . '<figcaption>' . pieHtml($frase['pie']) . "</figcaption>\n"
        . "</figure>\n";
}

/**
 * Una página de demostración, autónoma (con la hoja y el script dentro), para probar el juego sin montar nada.
 * No es la forma de integrarlo: en un sitio, la hoja y el script van como archivos aparte.
 *
 * @param list<string> $fragmentos
 */
function paginaDemoDelJuego(string $css, string $js, array $fragmentos): string
{
    if (str_contains($js, '</script')) {
        throw new RuntimeException('web/juego.js no puede contener «</script».');
    }
    $figuras = implode("\n", $fragmentos);
    $tintaClara = TINTA_CLARA;
    $tintaOscura = TINTA_OSCURA;
    return <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>Adivina la categoría</title>
<!-- Generado por citas-pos/bin/render.php. No editar a mano. -->
<style>
body { margin: 0; padding: 24px 16px 48px; font-family: system-ui, sans-serif; background: #d9d9de; color: $tintaClara; }
@media (prefers-color-scheme: dark) { body { background: #0c0c10; color: $tintaOscura; } }
main { max-width: 52rem; margin: 0 auto; display: grid; gap: 20px; }
h1 { font-size: 1.4rem; margin: 0; }
.nota { margin: 0; font-size: 0.875rem; opacity: 0.8; }
$css
</style>
</head>
<body>
<main>
<h1>Adivina la categoría</h1>
<p class="nota">Página de prueba. Las frases las escribió quien armó el prototipo y no son citas; sus etiquetas están puestas a mano y ningún hablante nativo las ha revisado.</p>
$figuras
</main>
<script>
$js
</script>
</body>
</html>

HTML;
}

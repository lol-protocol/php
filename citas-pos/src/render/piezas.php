<?php

declare(strict_types=1);

/** Los fragmentos HTML de una frase: para el correo (estilos en línea) y para el sitio (clases de citas-pos.css). */

/**
 * @param array<string, array<string, mixed>> $categorias
 * @param array<string, mixed> $frase
 * @param array<string, array<string, mixed>> $grupos
 */
function palabrasHtml(array $categorias, array $frase, bool $enLinea, array $grupos): string
{
    $html = '';
    foreach (piezasDeFrase($categorias, $frase['id'], $frase['texto'], $frase['palabras']) as $pieza) {
        if ($pieza['categoria'] === null) {
            $html .= htmlConSaltos($pieza['texto']);
            continue;
        }
        $categoria = $pieza['categoria'];
        $titulo = escaparHtml($pieza['codigo'] . ' · ' . $categoria['nombre']);
        if ($enLinea) {
            $estiloDeSubrayado = ESTILO_DE_MARCA[$grupos[$categoria['grupo']]['marca']];
            $estilo = "color:{$categoria['claro']}";
            if ($estiloDeSubrayado !== 'none') {
                $estilo .= ";text-decoration:underline;text-decoration-style:$estiloDeSubrayado;text-decoration-thickness:2px;text-underline-offset:5px";
            }
            $html .= "<span style=\"$estilo\" title=\"$titulo\">" . escaparHtml($pieza['texto']) . '</span>';
        } else {
            $html .= '<span class="w" data-c="' . escaparHtml($pieza['codigo']) . '" data-g="' . escaparHtml($categoria['grupo']) . "\" title=\"$titulo\">" . escaparHtml($pieza['texto']) . '</span>';
        }
    }
    return $html;
}

/** @param array{string, string}|null $autorYObra */
function pieHtml(?array $autorYObra): string
{
    return $autorYObra === null ? 'Frase de prueba; no es una cita.' : '— ' . escaparHtml($autorYObra[0]) . ', <i>' . escaparHtml($autorYObra[1]) . '</i>';
}

/**
 * @param array<string, mixed> $paleta
 * @param array<string, array<string, mixed>> $categorias
 * @param array<string, mixed> $frase
 */
function piezaDeCorreo(array $paleta, array $categorias, array $frase): string
{
    $fondo = $paleta['fondo']['claro'];
    $cuerpo = palabrasHtml($categorias, $frase, true, $paleta['grupos']);
    $html = '<div lang="' . escaparHtml($frase['lang']) . "\" style=\"background:$fondo;padding:16px 20px;border-radius:8px;\">\n"
        . "<p style=\"margin:0;font:22px/2 Georgia,'Times New Roman',serif;color:" . TINTA_CLARA . ";\">$cuerpo</p>\n"
        . '<p style="margin:8px 0 0;font:13px/1.4 Arial,Helvetica,sans-serif;color:' . TINTA_SUAVE_CLARA . ';">' . pieHtml($frase['pie']) . "</p>\n"
        . "</div>\n";
    foreach (['<style', 'class=', 'http', '<script', '<img', 'url('] as $prohibido) {
        if (str_contains($html, $prohibido)) {
            throw new RuntimeException("{$frase['id']}: el fragmento del correo no puede llevar «{$prohibido}».");
        }
    }
    return $html;
}

/**
 * @param array<string, mixed> $paleta
 * @param array<string, array<string, mixed>> $categorias
 * @param array<string, mixed> $frase
 */
function piezaDeSitio(array $paleta, array $categorias, array $frase): string
{
    $cuerpo = palabrasHtml($categorias, $frase, false, $paleta['grupos']);
    return '<figure class="citas-pos" lang="' . escaparHtml($frase['lang']) . "\">\n"
        . "<blockquote><p>$cuerpo</p></blockquote>\n"
        . '<figcaption>' . pieHtml($frase['pie']) . "</figcaption>\n"
        . "</figure>\n";
}

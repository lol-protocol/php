<?php

declare(strict_types=1);

function escaparHtml(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Un texto para HTML: escapado y con cada salto de línea como <br>. */
function htmlConSaltos(string $texto): string
{
    return nl2br(escaparHtml($texto), false);
}

/** Un valor cualquiera de un JSON para citarlo en un mensaje de error: los textos tal cual, lo demás como JSON. */
function valorEnMensaje(mixed $valor): string
{
    return is_string($valor) ? $valor : (json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: gettype($valor));
}

function esTextoNoVacio(mixed $valor): bool
{
    return is_string($valor) && trim($valor) !== '';
}

/** ¿Es una lista (no vacía) cuyos elementos son todos textos no vacíos? */
function esListaDeTextos(mixed $valor): bool
{
    return is_array($valor) && $valor !== [] && array_filter($valor, static fn (mixed $texto): bool => !esTextoNoVacio($texto)) === [];
}

/** Un texto para compararlo: en NFC (si hay intl) y con todo espacio, salto de línea incluido, reducido a uno. */
function normalizarTexto(string $texto): string
{
    if (class_exists(Normalizer::class)) {
        $texto = Normalizer::normalize($texto, Normalizer::FORM_C) ?: $texto;
    }
    return trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);
}

/**
 * ¿Aparece el texto de la cita, exactamente y sin tocar la puntuación, en el extracto de la fuente? Solo se ignoran
 * los saltos de línea y los espacios repetidos: un verso partido en dos líneas sigue siendo el mismo verso.
 */
function contieneTexto(string $extracto, string $texto): bool
{
    $buscado = normalizarTexto($texto);
    return $buscado !== '' && str_contains(normalizarTexto($extracto), $buscado);
}

/** «1 palabra», «2 palabras». */
function conPlural(int $cantidad, string $singular, string $plural): string
{
    return $cantidad . ' ' . ($cantidad === 1 ? $singular : $plural);
}

/**
 * Hasta $maximo líneas de un texto que contienen lo buscado (sin distinguir espacios repetidos), con su número.
 *
 * @return list<array{int, string}> [número de línea desde 1, línea]
 */
function lineasConTexto(string $texto, string $buscado, int $maximo = 5): array
{
    $buscado = normalizarTexto($buscado);
    if ($buscado === '') {
        return []; // como contieneTexto(): lo vacío no está en ninguna parte
    }
    $halladas = [];
    foreach (preg_split('/\R/u', $texto) ?: [] as $indice => $linea) {
        if (str_contains(normalizarTexto($linea), $buscado)) {
            $halladas[] = [$indice + 1, trim($linea)];
            if (count($halladas) === $maximo) {
                break;
            }
        }
    }
    return $halladas;
}

<?php

declare(strict_types=1);

/** Lo que pide una cita «verificada» (docs/CRITERIOS.md): texto exacto, su edición y dos fuentes de sitios distintos. */

/**
 * Una fuente de una cita verificada: nombre, url https:// con dominio, fecha de consulta no futura y coincide: true.
 * Devuelve el error, o null si está bien.
 */
function errorDeFuente(mixed $fuente, string $donde, int $numero): ?string
{
    if (!is_array($fuente) || !esTextoNoVacio($fuente['nombre'] ?? null) || !is_string($fuente['url'] ?? null) || !str_starts_with($fuente['url'], 'https://') || !esFechaNoFutura($fuente['consultada'] ?? null) || ($fuente['coincide'] ?? null) !== true) {
        return "$donde: la fuente $numero necesita nombre, url https://, consultada (AAAA-MM-DD, no posterior a hoy) y coincide: true.";
    }
    return dominioPrincipal($fuente['url']) === '' ? "$donde: la fuente $numero necesita una url con dominio." : null;
}

/**
 * Una cita verificada: texto exacto de 6 a 20 palabras, su edición y al menos dos fuentes de sitios distintos.
 *
 * @param array<string, mixed> $cita
 * @param array<string, mixed> $idioma el registro del idioma de datos/estaticos/idiomas.json
 * @return list<string>
 */
function erroresDeVerificada(array $cita, string $donde, array $idioma): array
{
    $errores = [];
    if (!esTextoNoVacio($cita['texto'])) {
        $errores[] = "$donde: una cita verificada necesita su texto exacto.";
    } else {
        $cantidad = contarPalabras($cita, $idioma);
        if ($cantidad === null) {
            $errores[] = "$donde: en {$idioma['codigo']} las palabras no van separadas por espacios; para contarlas hacen falta las etiquetas (o la extensión intl de PHP).";
        } elseif ($cantidad < MINIMO_DE_PALABRAS || $cantidad > MAXIMO_DE_PALABRAS) {
            $errores[] = "$donde: el texto tiene " . conPlural($cantidad, 'palabra', 'palabras') . '; debe tener entre ' . MINIMO_DE_PALABRAS . ' y ' . MAXIMO_DE_PALABRAS . '.';
        }
    }
    if (!esTextoNoVacio($cita['edicion'])) {
        $errores[] = "$donde: una cita verificada necesita la edición de la que sale.";
    }
    $dominios = [];
    foreach ($cita['fuentes'] as $indice => $fuente) {
        $error = errorDeFuente($fuente, $donde, $indice + 1);
        if ($error !== null) {
            $errores[] = $error;
            continue;
        }
        $dominios[dominioPrincipal($fuente['url'])] = true;
    }
    if (count($dominios) < 2) {
        $errores[] = "$donde: una cita verificada necesita al menos dos fuentes de sitios distintos que coincidan; se cuenta el dominio principal, sin «www.» ni subdominios (hay " . count($dominios) . ').';
    }
    return $errores;
}

<?php

declare(strict_types=1);

/**
 * Las reglas de una ficha de datos/dinamicos/citas.json (docs/CRITERIOS.md): qué debe tener cada cita según su estado
 * y que ninguna figure como «verificada» sin texto exacto, edición y dos fuentes de sitios distintos.
 *
 * No comprueba que el texto coincida con la fuente (eso es trabajo de una persona o del revisor automático,
 * bin/revisar-auto.php, que lo hace contra los extractos guardados): comprueba que la ficha diga lo que hace falta
 * para poder comprobarlo.
 */

/**
 * Autor, obra, ubicación, fallecimiento, derechos y tema: lo que toda ficha lleva, sea cual sea su estado.
 *
 * @param array<string, mixed> $cita
 * @return list<string>
 */
function erroresDeDatosBasicos(array $cita, string $donde): array
{
    $errores = [];
    if (!esTextoNoVacio($cita['autor'] ?? null) || !esTextoNoVacio($cita['obra'] ?? null) || !esTextoNoVacio($cita['ubicacion'] ?? null)) {
        $errores[] = "$donde: autor, obra y ubicacion son obligatorios.";
    }
    $limite = ultimoAnioDeFallecimiento();
    if (!is_int($cita['fallecimiento'] ?? null)) {
        $errores[] = "$donde: fallecimiento debe ser un año (entero).";
    } elseif ($cita['fallecimiento'] > $limite && $cita['estado'] !== 'descartada') {
        $errores[] = "$donde: el autor murió en {$cita['fallecimiento']}; solo entran fallecidos hasta $limite (o la cita queda «descartada»).";
    }
    if (array_key_exists('escritura', $cita) && $cita['escritura'] !== null && !esEscrituraValida($cita['escritura'])) {
        $errores[] = "$donde: escritura debe ser un código ISO 15924 de cuatro letras (por ejemplo Hans).";
    }
    if (!esTextoNoVacio($cita['dominio_publico'] ?? null)) {
        $errores[] = "$donde: dominio_publico debe explicar cómo se comprobó.";
    }
    if (!esListaDeTextos($cita['tema'] ?? null)) {
        $errores[] = "$donde: tema debe ser una lista de textos, no vacía.";
    }
    return $errores;
}

/**
 * Lo que pide cada estado a una ficha que aún no es «verificada»: qué falta comprobar, o por qué se descartó.
 *
 * @param array<string, mixed> $cita
 * @return list<string>
 */
function erroresDeEstadoPendiente(array $cita, string $donde): array
{
    $errores = [];
    if ($cita['texto'] === null && $cita['etiquetas'] !== null) {
        $errores[] = "$donde: no puede tener etiquetas sin texto.";
    }
    if ($cita['estado'] === 'sin-verificar') {
        if (!esListaDeTextos($cita['por_comprobar'] ?? null)) {
            $errores[] = "$donde: una cita sin verificar debe decir qué falta comprobar (por_comprobar, lista no vacía).";
        }
    }
    if ($cita['estado'] === 'descartada' && !esTextoNoVacio($cita['motivo_descarte'] ?? null)) {
        $errores[] = "$donde: una cita descartada necesita motivo_descarte.";
    }
    return $errores;
}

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

/**
 * Las etiquetas, si las hay: cada una [forma, categoría UPOS] y, juntas, el texto sin espacios.
 *
 * @param array<string, mixed> $cita
 * @return list<string>
 */
function erroresDeEtiquetas(array $cita, string $donde): array
{
    if (!is_array($cita['etiquetas'] ?? null) || !esTextoNoVacio($cita['texto'] ?? null)) {
        return [];
    }
    $unido = '';
    foreach ($cita['etiquetas'] as $par) {
        if (!is_array($par) || count($par) !== 2 || !is_string($par[0]) || !in_array($par[1], UPOS, true)) {
            return ["$donde: cada etiqueta debe ser [forma, categoría UPOS]."];
        }
        $unido .= $par[0];
    }
    return $unido === preg_replace('/\s+/u', '', (string) $cita['texto']) ? [] : ["$donde: las palabras de las etiquetas no reconstruyen el texto."];
}

/**
 * Todos los errores de una ficha.
 *
 * @param array<string, mixed> $cita
 * @param array<string, mixed> $idioma el registro del idioma de datos/estaticos/idiomas.json
 * @return list<string>
 */
function erroresDeCita(array $cita, string $donde, array $idioma): array
{
    $errores = erroresDeDatosBasicos($cita, $donde);
    if (!is_array($cita['fuentes'] ?? null) || !array_is_list($cita['fuentes'])) {
        return [...$errores, "$donde: fuentes debe ser una lista."];
    }
    array_push($errores, ...erroresDeEstadoPendiente($cita, $donde));
    if ($cita['estado'] === 'verificada') {
        array_push($errores, ...erroresDeVerificada($cita, $donde, $idioma));
    }
    return [...$errores, ...erroresDeEtiquetas($cita, $donde)];
}

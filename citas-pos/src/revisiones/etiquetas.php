<?php

declare(strict_types=1);

/**
 * Cada palabra con su categoría y el lugar donde empieza, contando solo los caracteres que no son espacio: dos
 * etiquetadores que parten distinto el texto no coinciden en una palabra que no parten igual, pero sí en el resto.
 *
 * @param list<array{string, string}> $palabras
 * @return array<string, string> "lugar|forma" => categoría
 */
function posicionesDePalabras(array $palabras): array
{
    $mapa = [];
    $lugar = 0;
    foreach ($palabras as [$forma, $categoria]) {
        $mapa[$lugar . '|' . $forma] = $categoria;
        $lugar += mb_strlen(preg_replace('/\s+/u', '', $forma) ?? $forma);
    }
    return $mapa;
}

/** ¿Es una lista de pares [palabra, categoría], los dos textos? (La validez de la categoría la mira bin/comprobar-citas.php.) */
function sonParesDeEtiqueta(mixed $etiquetas): bool
{
    if (!is_array($etiquetas) || !array_is_list($etiquetas)) {
        return false;
    }
    foreach ($etiquetas as $par) {
        if (!is_array($par) || !array_is_list($par) || count($par) !== 2 || !is_string($par[0]) || !is_string($par[1])) {
            return false;
        }
    }
    return true;
}

function porcentajeSinCerosFinales(float $porcentaje): string
{
    return rtrim(rtrim(sprintf('%.1f', $porcentaje), '0'), '.');
}

/**
 * Alcance «etiquetas»: reconstruyen el texto y coinciden con las de un segundo etiquetador.
 *
 * @param array<string, mixed> $cita
 * @param array{herramienta: string, etiquetas: array<string, list<array{string, string}>>}|null $segundo
 * @return array{string, string}|null veredicto y nota, o null si no hay con qué comparar
 */
function revisarEtiquetas(array $cita, ?array $segundo, float $minimo): ?array
{
    if (!sonParesDeEtiqueta($cita['etiquetas'])) {
        return ['dudoso', 'Las etiquetas no tienen la forma [palabra, categoría].'];
    }
    try {
        repartirFraseEnPalabras((string) $cita['id'], (string) $cita['texto'], $cita['etiquetas']);
    } catch (RuntimeException $error) {
        return ['dudoso', 'Las etiquetas no reconstruyen el texto: ' . $error->getMessage()];
    }
    if ($segundo === null) {
        return null;
    }
    $deLaOtra = $segundo['etiquetas'][$cita['id']] ?? null;
    if ($deLaOtra === null) {
        return null;
    }
    $propias = posicionesDePalabras($cita['etiquetas']);
    $ajenas = posicionesDePalabras($deLaOtra);
    $total = max(count($propias), count($ajenas));
    $iguales = count(array_filter($propias, static fn (string $categoria, string $clave): bool => ($ajenas[$clave] ?? null) === $categoria, ARRAY_FILTER_USE_BOTH));
    $acuerdo = $total === 0 ? 0.0 : 100 * $iguales / $total;
    $resumen = sprintf('%.1f %% de acuerdo con %s (%d de %d palabras)', $acuerdo, $segundo['herramienta'], $iguales, $total);
    $minimoTexto = porcentajeSinCerosFinales($minimo);
    if ($acuerdo >= $minimo) {
        return ['correcto', "$resumen; el mínimo es $minimoTexto %."];
    }
    $distintas = [];
    foreach ($propias as $clave => $categoria) {
        if (($ajenas[$clave] ?? null) !== $categoria) {
            $distintas[] = explode('|', $clave, 2)[1] . ' (' . $categoria . ' / ' . ($ajenas[$clave] ?? 'otra segmentación') . ')';
        }
    }
    return ['dudoso', "$resumen, por debajo del mínimo de $minimoTexto %. Difieren: " . implode(', ', array_slice($distintas, 0, 5)) . (count($distintas) > 5 ? '…' : '') . '.'];
}

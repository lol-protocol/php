<?php

declare(strict_types=1);

/** Deltas contra el promedio y los presets de país (el «alcance» de un universo). */

function api_delta_pct(int|float $value, int|float|null $average): ?float
{
    if ($average === null || $average <= 0) {
        return null;
    }
    return (($value - $average) / $average) * 100;
}

/**
 * @param array{presets: list<array{key: string, label: string, countries: list<string>}>, countries: array<string,string>} $groups lo que devuelve AlmacenDatos::groups()
 * @return string[]|null null = sin filtro de país (todos los países)
 */
function api_resolve_scope_countries(string $scope, array $groups): ?array
{
    if ($scope === '' || $scope === 'all') {
        return null;
    }
    if (str_starts_with($scope, 'preset:')) {
        $key = substr($scope, strlen('preset:'));
        foreach ($groups['presets'] as $preset) {
            if ($preset['key'] === $key) {
                return $preset['countries'];
            }
        }
        return null;
    }
    if (str_starts_with($scope, 'country:')) {
        return [substr($scope, strlen('country:'))];
    }
    return null;
}

/**
 * Etiqueta legible del universo de comparación, o null si no hay una específica:
 * justo los casos en que api_resolve_scope_countries() no aplica filtro de país
 * ("all", vacío, preset desconocido, formato no reconocido). "Todos los países"
 * es texto de interfaz, no dato: lo pone el frontend en el idioma elegido, así
 * el resumen de filtros no mezcla español con el resto en inglés.
 *
 * @param array{presets: list<array{key: string, label: string, countries: list<string>}>, countries: array<string,string>} $groups lo que devuelve AlmacenDatos::groups()
 */
function api_scope_label(string $scope, array $groups): ?string
{
    if (str_starts_with($scope, 'preset:')) {
        $key = substr($scope, strlen('preset:'));
        foreach ($groups['presets'] as $preset) {
            if ($preset['key'] === $key) {
                return $preset['label'];
            }
        }
        // Preset desconocido (ej. borrado después de guardar un filtro con él):
        // mismo criterio que api_resolve_scope_countries, nunca el string crudo.
        return null;
    }
    if (str_starts_with($scope, 'country:')) {
        $code = substr($scope, strlen('country:'));
        return $groups['countries'][$code] ?? $code;
    }
    return null;
}

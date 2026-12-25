<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

/** Deltas contra el promedio y los presets de país (el «alcance» de un universo). */
final class Alcance
{
    public static function deltaPct(int|float $value, int|float|null $average): ?float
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
    public static function paisesDelAlcance(string $scope, array $groups): ?array
    {
        return self::resolver($scope, $groups)['paises'] ?? null;
    }

    /**
     * Etiqueta legible del universo de comparación, o null si no hay una específica:
     * justo los casos en que self::paisesDelAlcance() no aplica filtro de país
     * ("all", vacío, preset desconocido, formato no reconocido). "Todos los países"
     * es texto de interfaz, no dato: lo pone el frontend en el idioma elegido, así
     * el resumen de filtros no mezcla español con el resto en inglés.
     *
     * @param array{presets: list<array{key: string, label: string, countries: list<string>}>, countries: array<string,string>} $groups lo que devuelve AlmacenDatos::groups()
     */
    public static function etiqueta(string $scope, array $groups): ?string
    {
        return self::resolver($scope, $groups)['etiqueta'] ?? null;
    }

    /**
     * Qué países y qué etiqueta le tocan a un scope («preset:latam», «country:AR»), o null si no filtra por país: «all»,
     * vacío, otro formato, sin clave o un preset desconocido (ej. borrado después de guardar un filtro con él).
     *
     * @param array{presets: list<array{key: string, label: string, countries: list<string>}>, countries: array<string,string>} $groups lo que devuelve AlmacenDatos::groups()
     * @return array{paises: list<string>, etiqueta: string}|null
     */
    private static function resolver(string $scope, array $groups): ?array
    {
        [$tipo, $clave] = explode(':', $scope, 2) + [1 => ''];
        if ($tipo === 'country' && $clave !== '') {
            return ['paises' => [$clave], 'etiqueta' => $groups['countries'][$clave] ?? $clave];
        }
        foreach ($tipo === 'preset' ? $groups['presets'] : [] as $preset) {
            if ($preset['key'] === $clave) {
                return ['paises' => $preset['countries'], 'etiqueta' => $preset['label']];
            }
        }

        return null;
    }
}

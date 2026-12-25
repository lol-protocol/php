<?php

declare(strict_types=1);

namespace App\Routing;

class ConfigValidator
{
    /**
     * @param array<string, mixed> $config
     */
    public static function validate(array $config): void
    {
        $porLargo = $config['by_length'] ?? [];
        // A PHP array cannot repeat a key, so a repeated digit length cannot get here: the
        // mistake that can is a key that is not a digit count at all.
        foreach ($porLargo as $largo => $entrada) {
            self::exigir(is_int($largo) && $largo >= 1, "by_length key '{$largo}' must be a positive number of digits");
            self::exigir(isset($entrada['type'], $entrada['controller']), "Invalid by_length entry at length {$largo}");
            if (isset($entrada['filtros'])) {
                self::filtros($porLargo, $entrada, "by_length entry at length {$largo}");
            }
            self::exigir(is_bool($entrada['verificador'] ?? false), "by_length entry at length {$largo}: verificador must be true or false");
            self::exigir(is_bool($entrada['noindex'] ?? false), "by_length entry at length {$largo}: noindex must be true or false");
        }

        foreach ($config['reserved'] ?? [] as $clave => $entrada) {
            self::reservada($config, (string)$clave, $entrada);
        }

        foreach ($config['archivos'] ?? [] as $nombre => $entrada) {
            self::exigir(isset($entrada['controller'], $entrada['method']), "Invalid archivos entry for '{$nombre}'");
        }

        // A redirect target is a local path: "//host" would send the browser elsewhere.
        foreach ($config['redirect'] ?? [] as $desde => $hacia) {
            self::exigir(is_string($hacia) && preg_match('#^/(?!/)#', $hacia) === 1, "Invalid redirect target for '{$desde}'");
        }

        self::exigir(!isset($config['place']) || isset($config['place']['controller']), 'Invalid place entry: missing controller');
        $sinIndice = $config['place']['noindex'] ?? [];
        self::exigir(is_array($sinIndice) && array_diff($sinIndice, array_keys($config['place']['actions'] ?? [])) === [], 'place: noindex must be a list of its actions');
    }

    /**
     * The filters a type takes in its URL: a list of other types of the site.
     *
     * @param array<int, array<string, mixed>> $porLargo
     * @param array<string, mixed> $entrada
     */
    private static function filtros(array $porLargo, array $entrada, string $donde): void
    {
        $filtros = $entrada['filtros'];
        self::exigir(
            is_array($filtros) && $filtros !== [] && count(array_unique($filtros)) === count($filtros),
            "{$donde}: filtros must be a list of distinct types"
        );
        $tipos = array_column($porLargo, 'type');
        foreach ($filtros as $filtro) {
            self::exigir(in_array($filtro, $tipos, true) && $filtro !== $entrada['type'], "{$donde}: filtro '{$filtro}' is not another type of the site");
        }
        // A filter is told from an action by its width: it needs 2 or more digits.
        foreach ($porLargo as $largo => $otra) {
            self::exigir($largo >= 2 || !in_array($otra['type'], $filtros, true), "{$donde}: filtro '{$otra['type']}' has 1 digit, which is an action");
        }
    }

    /**
     * A reserved path. The router asks by_length, then place, then reserved, and the first that matches wins: a reserved
     * key one of them also matches would never be reached.
     *
     * @param array<string, mixed> $config
     * @param mixed $entrada an array with its controller, if the entry is right
     */
    private static function reservada(array $config, string $clave, mixed $entrada): void
    {
        self::exigir(isset($entrada['controller']), "Invalid reserved entry for key '{$clave}'");
        self::exigir(
            !ctype_digit($clave) || !isset($config['by_length'][strlen($clave)]),
            "Reserved entry '{$clave}' is shadowed by by_length[" . strlen($clave) . ']'
        );
        self::exigir(
            !isset($config['place']) || preg_match('/^[a-z]{2}$/', $clave) !== 1,
            "Reserved entry '{$clave}' is shadowed by place: a 2-letter segment is a country"
        );
        self::exigir(is_bool($entrada['noindex'] ?? false), "Reserved entry '{$clave}': noindex must be true or false");
        self::exigir(
            !isset($entrada['ruta']) || (is_int($entrada['ruta']) && isset($entrada['method'])),
            "Reserved entry '{$clave}': ruta needs a segment count and a method"
        );
    }

    /** @throws \InvalidArgumentException with $siNo when $cumple is false */
    private static function exigir(bool $cumple, string $siNo): void
    {
        if (!$cumple) {
            throw new \InvalidArgumentException($siNo);
        }
    }
}

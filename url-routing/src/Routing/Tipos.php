<?php

declare(strict_types=1);

namespace App\Routing;

/** What the routes config says about the resource types: their digit width, their actions, and whether an id carries a check digit. */
final class Tipos
{
    /** @param array<string, mixed> $config */
    public static function largo(array $config, string $type): int|null
    {
        foreach ($config['by_length'] ?? [] as $length => $entry) {
            if ($entry['type'] === $type) {
                return $length;
            }
        }

        return null;
    }

    /**
     * Reverse of largo(): the type a digit count selects, if any.
     *
     * @param array<string, mixed> $config
     */
    public static function paraLargo(array $config, int $length): string|null
    {
        return $config['by_length'][$length]['type'] ?? null;
    }

    /**
     * The code of the action $method of $type's pages, the digit after the id (/{id}/{code}/), as the config says it;
     * null when the type has no such action.
     *
     * @param array<string, mixed> $config
     */
    public static function codigoDeAccion(array $config, string $type, string $method): int|null
    {
        $largo = self::largo($config, $type);
        if ($largo === null) {
            return null;
        }
        $codigo = array_search($method, $config['by_length'][$largo]['actions'] ?? [], true);

        return $codigo === false ? null : (int)$codigo;
    }

    /**
     * Whether the page of these segments stays out of search engines, as the config says it: a type or a reserved path
     * with `'noindex' => true`, or a place's action listed in the `noindex` of `place`.
     *
     * @param array<string, mixed> $config
     * @param list<string> $segments
     */
    public static function noindex(array $config, array $segments): bool
    {
        $primero = $segments[0] ?? '';
        if (ctype_digit($primero) && isset($config['by_length'][strlen($primero)])) {
            return ($config['by_length'][strlen($primero)]['noindex'] ?? false) === true;
        }
        if (isset($config['reserved'][$primero])) {
            return ($config['reserved'][$primero]['noindex'] ?? false) === true;
        }
        $ultimo = end($segments);

        return (new PlaceMatchStrategy())->matches($segments, $config) && ctype_digit((string)$ultimo) && in_array((int)$ultimo, $config['place']['noindex'] ?? [], true);
    }

    /**
     * Whether ids carry a check digit here (IDS_DIGITO_VERIFICADOR, see DigitoVerificador) and this one's does not add up.
     * A type whose entry says `'verificador' => false` (an order's random code) is never checked.
     *
     * @param array<string, mixed> $config
     */
    public static function digitoNoCoincide(array $config, string $id): bool
    {
        if (!ctype_digit($id) || !\App\Support\Dominio\DigitoVerificador::activo()) {
            return false;
        }
        $entrada = $config['by_length'][strlen($id)] ?? null;

        return $entrada !== null && ($entrada['verificador'] ?? true) !== false && !\App\Support\Dominio\DigitoVerificador::esValido($id);
    }
}

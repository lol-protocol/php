<?php

declare(strict_types=1);

namespace App\Routing;

use App\Support\Dominio\DigitoVerificador;

/**
 * Why a path matches nothing, read from its shape and the route config alone (HTML, already escaped). It never looks at
 * the database: a hint must not tell a missing id from a private one.
 */
final class Pista
{
    /**
     * @param list<string> $segments
     * @param array<string, mixed> $config
     */
    public static function de(array $segments, array $config): ?string
    {
        $primero = $segments[0] ?? '';
        $porLargo = $config['by_length'] ?? [];

        if (ctype_digit($primero)) {
            $entrada = $porLargo[strlen($primero)] ?? null;
            if ($entrada === null) {
                return self::deLargo($primero, $porLargo);
            }
            // The id, and the filters after it when this type takes them (they are ids too).
            $ids = [$primero];
            if (($entrada['filtros'] ?? []) !== []) {
                $ids = array_merge($ids, array_filter(array_slice($segments, 1), static fn(string $s): bool => ctype_digit($s) && strlen($s) >= 2));
            }
            foreach ($ids as $id) {
                if (Tipos::digitoNoCoincide($config, $id)) {
                    return 'El último dígito de un id es de verificación y este no coincide: el id está mal copiado o mal escrito.';
                }
            }

            $acciones = $entrada['actions'] ?? [];
            $lista = implode(', ', array_map(
                static fn(int|string $codigo, string $metodo): string => "{$codigo} {$metodo}",
                array_keys($acciones),
                $acciones
            ));
            $tipo = htmlspecialchars($entrada['type']);

            return count($segments) > 2 || $acciones === []
                ? "Una URL de {$tipo} admite " . ($acciones === [] ? 'solo el id, sin acciones.' : "una sola acción: {$lista}.")
                : "{$tipo} no tiene esa acción. Sus acciones: {$lista}.";
        }

        return match (true) {
            isset($config['place']) && preg_match('/^[a-z]{2}$/', $primero) === 1
                => 'Un lugar es país (2 letras), región y ciudad (1-3 letras cada una), y como mucho una acción: /mx/jal/gdl/1/.',
            preg_match('/^[a-z]{3}$/', $primero) === 1
                => 'Un código de 3 letras es un idioma, y el idioma va en el subdominio (eng.…, spa.…), no en la ruta.',
            preg_match('/^[a-z]{4,}$/', $primero) === 1
                => 'Las URLs de este sitio no llevan palabras. Para buscar, usa el buscador.',
            preg_match('/^[a-z]$/', $primero) === 1 => 'No existe esa función.',
            default => null,
        };
    }

    /**
     * An id whose digit count no type uses: say so, and which padded ids it could have meant.
     *
     * @param array<int, array<string, mixed>> $porLargo
     */
    private static function deLargo(string $id, array $porLargo): string
    {
        $largo = strlen($id);
        $opciones = [];
        foreach ($porLargo as $ancho => $entrada) {
            // A random code (an order's) padded from a guess is never the right one: don't suggest it.
            // (With a check digit, a padded guess would not be valid either.)
            if ($ancho > $largo && ($entrada['sugerir'] ?? true) && !DigitoVerificador::activo()) {
                $url = '/' . str_pad($id, $ancho, '0', STR_PAD_LEFT) . '/';
                $opciones[] = '<a href="' . $url . '">' . $url . '</a> (' . htmlspecialchars($entrada['type']) . ')';
            }
        }

        $texto = "Ningún tipo usa {$largo} dígitos: cada tipo tiene un ancho fijo, con ceros a la izquierda.";
        return $opciones === [] ? $texto : $texto . ' ¿Quisiste decir ' . implode(', ', $opciones) . '?';
    }
}

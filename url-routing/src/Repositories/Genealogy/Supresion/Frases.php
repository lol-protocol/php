<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

/**
 * The sentences of the draft that only count: events, relatives and collections, and the counting helpers. Never a
 * date, a place, a description, a title or a name.
 *
 * Part of App\Repositories\Genealogy\Supresion\ResumenLegible: it only holds the methods.
 */
trait Frases
{
    /** @param list<array<string, mixed>> $sucesos */
    private function lineaDeSucesos(array $sucesos): string
    {
        return $sucesos === []
            ? 'No apareces en ningún suceso (nacimientos, matrimonios, defunciones…).'
            : 'Apareces en ' . self::cantidad(count($sucesos), 'suceso', 'sucesos') . ' (' . self::contarPor($sucesos, 'tipo') . ').';
    }

    /** @param array{padre: bool, madre: bool, hijos: int, otros_vinculos: int} $familiares */
    private function lineaDeFamiliares(array $familiares): string
    {
        return 'Familiares registrados: padre ' . ($familiares['padre'] ? 'sí' : 'no') . ', madre ' . ($familiares['madre'] ? 'sí' : 'no')
            . ', ' . self::cantidad((int)$familiares['hijos'], 'hijo o hija', 'hijos o hijas')
            . ' y ' . self::cantidad((int)$familiares['otros_vinculos'], 'otro vínculo (cónyuge, padrino…)', 'otros vínculos (cónyuge, padrinos…)')
            . '. No damos sus nombres: son datos de ellos, no tuyos.';
    }

    /** @param list<array{id: int, nombre: mixed, publica: bool}> $colecciones */
    private function lineaDeColecciones(array $colecciones): string
    {
        if ($colecciones === []) {
            return 'No estás en ninguna colección.';
        }
        $publicas = count(array_filter($colecciones, static fn(array $coleccion): bool => $coleccion['publica']));

        return 'Estás en ' . self::cantidad(count($colecciones), 'colección', 'colecciones')
            . ' (' . self::cantidad($publicas, 'pública', 'públicas') . ' y ' . self::cantidad(count($colecciones) - $publicas, 'privada', 'privadas') . ').';
    }

    private static function cantidad(int $n, string $singular, string $plural): string
    {
        return $n . ' ' . ($n === 1 ? $singular : $plural);
    }

    /**
     * "clave1: 2, clave2: 1": how many rows have each value of $campo, in alphabetical order.
     *
     * @param list<array<string, mixed>> $filas
     */
    private static function contarPor(array $filas, string $campo): string
    {
        $conteo = array_count_values(array_map(static fn(array $fila): string => (string)$fila[$campo], $filas));
        ksort($conteo);

        return implode(', ', array_map(static fn(string $valor, int $n): string => "{$valor}: {$n}", array_keys($conteo), $conteo));
    }
}

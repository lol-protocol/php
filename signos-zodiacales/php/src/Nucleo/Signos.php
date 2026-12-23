<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use InvalidArgumentException;

/** Búsqueda de signos en datos/signos.json. Uso interno: la API es Zodiaco. */
final class Signos
{
    /** @return list<array<string, mixed>> Los signos de un tipo («occidental» o «chino»), en el orden de los datos. */
    public static function signosDeTipo(string $tipo): array
    {
        return array_values(array_filter(Datos::cargarDatos()['signos'], fn (array $s): bool => $s['tipo'] === $tipo));
    }

    /** La posición (desde 0) de un signo entre los de su tipo, o null si no hay ninguno con ese id. */
    public static function posicion(string $tipo, string $id): ?int
    {
        $posicion = array_search($id, array_column(self::signosDeTipo($tipo), 'id'), true);
        return $posicion === false ? null : $posicion;
    }

    /** @return list<array<string, mixed>> */
    public static function occidentales(): array
    {
        return self::signosDeTipo('occidental');
    }

    /** @return array<string, mixed> */
    public static function signoOccidentalPorId(string $id): array
    {
        foreach (self::occidentales() as $signo) {
            if ($signo['id'] === $id) {
                return $signo;
            }
        }
        throw new InvalidArgumentException("signo occidental desconocido: '$id'");
    }
}

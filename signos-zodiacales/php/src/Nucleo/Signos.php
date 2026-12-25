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

    /** Como posicion(), pero un id que no es de ese tipo lanza una excepción. */
    public static function exigirPosicion(string $tipo, string $id): int
    {
        return self::posicion($tipo, $id)
            ?? throw new InvalidArgumentException(($tipo === 'chino' ? 'animal' : 'signo occidental') . " desconocido: '$id'");
    }

    /** @return list<array<string, mixed>> */
    public static function occidentales(): array
    {
        return self::signosDeTipo('occidental');
    }

    /** @return array<string, mixed> */
    public static function signoOccidentalPorId(string $id): array
    {
        return self::occidentales()[self::exigirPosicion('occidental', $id)];
    }
}

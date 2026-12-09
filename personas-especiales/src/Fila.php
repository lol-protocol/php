<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use PDO;
use UnexpectedValueException;

/**
 * Lectura comprobada de lo que devuelve la base. PDO entrega `mixed`; en vez de convertir
 * a texto a ciegas (un tipo inesperado se volvería «» sin avisar), se exige lo que el esquema promete.
 *
 * @internal
 */
final class Fila
{
    /** @param array<array-key, mixed> $fila */
    public static function texto(array $fila, string $columna): string
    {
        $valor = $fila[$columna] ?? null;
        if (!is_string($valor)) {
            throw new UnexpectedValueException("La columna {$columna} debía ser texto y no lo es.");
        }

        return $valor;
    }

    /** @param array<array-key, mixed> $fila */
    public static function entero(array $fila, string $columna): int
    {
        $valor = $fila[$columna] ?? null;
        if (!is_int($valor)) {
            throw new UnexpectedValueException("La columna {$columna} debía ser un entero y no lo es.");
        }

        return $valor;
    }

    /** @param array<array-key, mixed> $fila */
    public static function textoONulo(array $fila, string $columna): ?string
    {
        $valor = $fila[$columna] ?? null;

        return $valor === null ? null : self::texto($fila, $columna);
    }

    /**
     * Prepara, ejecuta y lee todas las filas de una consulta, ya comprobadas como filas. Es el patrón que
     * repetían el registro, la auditoría y el migrador.
     *
     * @param array<string|int, mixed> $parametros
     * @return list<array<array-key, mixed>>
     */
    public static function todas(PDO $pdo, string $sql, array $parametros = []): array
    {
        $consulta = $pdo->prepare($sql);
        $consulta->execute($parametros);

        $filas = [];
        while (($fila = self::deFetch($consulta->fetch(PDO::FETCH_ASSOC))) !== null) {
            $filas[] = $fila;
        }

        return $filas;
    }

    /**
     * La primera fila de una consulta, o null si no hay ninguna.
     *
     * @param array<string|int, mixed> $parametros
     * @return array<array-key, mixed>|null
     */
    public static function una(PDO $pdo, string $sql, array $parametros = []): ?array
    {
        return self::todas($pdo, $sql, $parametros)[0] ?? null;
    }

    /**
     * Lo que devuelve fetch(): una fila, o false si no hay más.
     *
     * @return array<array-key, mixed>|null
     */
    public static function deFetch(mixed $fetch): ?array
    {
        if ($fetch === false) {
            return null;
        }
        if (!is_array($fetch)) {
            throw new UnexpectedValueException('La base devolvió algo que no es una fila.');
        }

        return $fetch;
    }
}

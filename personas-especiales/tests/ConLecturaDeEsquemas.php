<?php

declare(strict_types=1);

namespace Tests;

use PDO;

/**
 * Leer un esquema de PostgreSQL: las columnas con su tipo y nulabilidad, los valores de un enum y lo que permite cada lista cerrada.
 */
trait ConLecturaDeEsquemas
{
    /**
     * @param list<string>|null $solo si se da, solo esas columnas
     * @return array<string, array{string, string}> columna => [tipo, nulable]
     */
    protected function columnas(PDO $pdo, string $esquema, string $tabla = 'exclusion', ?array $solo = null): array
    {
        $consulta = $pdo->prepare(
            'SELECT column_name, data_type, is_nullable FROM information_schema.columns
              WHERE table_schema = ? AND table_name = ? ORDER BY column_name'
        );
        $consulta->execute([$esquema, $tabla]);

        $columnas = [];
        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            if ($solo !== null && !in_array($fila['column_name'], $solo, true)) {
                continue;
            }
            // La hora es lo único que cambia a propósito: el sitio guarda `timestamp` (como el resto de sus tablas).
            $tipo = str_starts_with((string)$fila['data_type'], 'timestamp') ? 'timestamp' : (string)$fila['data_type'];
            $columnas[(string)$fila['column_name']] = [$tipo, (string)$fila['is_nullable']];
        }

        return $columnas;
    }

    /**
     * @param class-string<\BackedEnum> $enum
     * @return list<string>
     */
    protected static function valores(string $enum): array
    {
        $valores = array_map(static fn(\BackedEnum $caso): string => (string)$caso->value, $enum::cases());
        sort($valores);

        return $valores;
    }

    /**
     * Los valores que el CHECK de una columna admite, leídos del catálogo de la base: los literales de los CHECK que
     * miran solo esa columna. Complementa a aceptados(), que solo prueba los valores que se le dan: un valor de más en
     * la lista de una de las bases no estaría entre ellos.
     *
     * @return list<string>
     */
    protected function permitidos(PDO $pdo, string $esquema, string $columna, string $tabla = 'exclusion'): array
    {
        $consulta = $pdo->prepare(
            "SELECT pg_get_constraintdef(c.oid) FROM pg_constraint c
               JOIN pg_class t ON t.oid = c.conrelid JOIN pg_namespace n ON n.oid = t.relnamespace
               JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = c.conkey[1]
              WHERE c.contype = 'c' AND n.nspname = ? AND t.relname = ?
                AND array_length(c.conkey, 1) = 1 AND a.attname = ?"
        );
        $consulta->execute([$esquema, $tabla, $columna]);

        $valores = [];
        foreach ($consulta->fetchAll(PDO::FETCH_COLUMN) as $definicion) {
            if (preg_match_all("/'((?:[^']|'')*)'::text/", (string)$definicion, $literales) > 0) {
                array_push($valores, ...$literales[1]);
            }
        }
        $valores = array_values(array_unique($valores));
        sort($valores);

        return $valores;
    }
}

<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;

use PDO;
use PDOStatement;

/**
 * Base de los almacenes de PostgreSQL: guarda la conexión y ofrece los dos gestos que todos repetían,
 * abrir el almacén con la conexión de la aplicación y preparar-y-ejecutar una sentencia.
 */
abstract class Almacen
{
    final public function __construct(protected readonly PDO $pdo)
    {
    }

    /** El almacén sobre la conexión compartida de la aplicación (ConexionBd). */
    public static function abrir(): static
    {
        return new static(ConexionBd::obtener());
    }

    /**
     * Prepara y ejecuta una sentencia, y devuelve el cursor para leer filas (fetch*) o contar (rowCount).
     *
     * @param array<int|string,mixed> $parametros posicionales (?) o con nombre (:nombre)
     */
    protected function ejecutar(string $sql, array $parametros = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt;
    }
}

<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;

use PDO;
use PDOStatement;

/**
 * Base de los almacenes de PostgreSQL: guarda la conexión y ofrece los gestos que todos repetían:
 * abrir el almacén con la conexión de la aplicación, preparar-y-ejecutar una sentencia, leer una fila o un valor
 * y paginar una consulta.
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

    /**
     * La primera fila de una consulta, o null si no devuelve ninguna.
     *
     * @param array<int|string,mixed> $parametros posicionales (?) o con nombre (:nombre)
     * @return array<string,mixed>|null
     */
    protected function fila(string $sql, array $parametros = []): ?array
    {
        $fila = $this->ejecutar($sql, $parametros)->fetch();
        return $fila === false ? null : $fila;
    }

    /**
     * El valor de la primera columna de la primera fila, o null si no devuelve ninguna fila.
     *
     * @param array<int|string,mixed> $parametros posicionales (?) o con nombre (:nombre)
     */
    protected function valor(string $sql, array $parametros = []): mixed
    {
        $valor = $this->ejecutar($sql, $parametros)->fetchColumn();
        return $valor === false ? null : $valor;
    }

    /**
     * Una página de una consulta, con cuántas filas hay en total: el patrón de «COUNT(*) y luego LIMIT/OFFSET» que
     * repetían los almacenes. $sqlPagina no lleva LIMIT ni OFFSET (los pone esta función); los dos reciben los mismos
     * parámetros con nombre.
     *
     * @param array<string,mixed> $parametros con nombre (:nombre), sin «limite» ni «offset»
     * @return array{filas: list<array<string,mixed>>, total: int}
     */
    protected function paginar(string $sqlTotal, string $sqlPagina, array $parametros, int $pagina, int $porPagina): array
    {
        $total = (int) $this->ejecutar($sqlTotal, $parametros)->fetchColumn();
        $stmt = $this->pdo->prepare($sqlPagina . ' LIMIT :limite OFFSET :offset');
        foreach ($parametros as $nombre => $valor) {
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->bindValue('limite', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue('offset', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
        $stmt->execute();
        return ['filas' => $stmt->fetchAll(), 'total' => $total];
    }
}

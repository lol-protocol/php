<?php

declare(strict_types=1);

namespace App\Desarrollo;

use PDO;
use PDOStatement;

/** Inserta las filas de los datos de ejemplo: una sentencia preparada por tabla, que se arma la primera vez con las columnas dadas. */
final class FilasDeEjemplo
{
    /** @var array<string, PDOStatement> */
    private array $sentencias = [];

    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @param string $tabla y las claves de $fila son nombres fijos del codigo, nunca entrada de usuario
     * @param array<string, mixed> $fila columna => valor
     * @return int el id de la fila nueva
     */
    public function insertar(string $tabla, array $fila): int
    {
        $columnas = array_keys($fila);
        $sentencia = $this->sentencias[$tabla . ':' . implode(',', $columnas)] ??= $this->db->prepare(sprintf(
            'INSERT INTO %s (%s) VALUES (:%s) RETURNING id',
            $tabla,
            implode(', ', $columnas),
            implode(', :', $columnas)
        ));
        $sentencia->execute($fila);

        return (int) $sentencia->fetchColumn();
    }
}

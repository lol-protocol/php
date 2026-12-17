<?php

declare(strict_types=1);

namespace SistemaNuevo\Datos;

use PDO;

final class AlmacenFiltros extends Almacen
{
    /** @return list<array<string,mixed>> */
    public function obtenerTodos(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM filtros_guardados ORDER BY nombre');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        $stmt = $this->ejecutar('SELECT * FROM filtros_guardados WHERE id = ?', [$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function crear(string $nombre, string $scope, ?int $ageMin, ?int $ageMax, ?string $gender, ?string $tipoAccion): int
    {
        $this->ejecutar(
            'INSERT INTO filtros_guardados (nombre, scope, age_min, age_max, gender, tipo_accion)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$nombre, $scope, $ageMin, $ageMax, $gender, $tipoAccion]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function eliminar(int $id): bool
    {
        $stmt = $this->ejecutar('DELETE FROM filtros_guardados WHERE id = ?', [$id]);
        return $stmt->rowCount() > 0;
    }
}

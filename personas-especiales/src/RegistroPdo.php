<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DomainException;
use PDO;
use PDOException;

/**
 * Registro sobre la tabla `exclusion` (PostgreSQL; ver database/migraciones/).
 *
 * El SQL es estándar con parámetros; solo el código de error 23505 (unique_violation) es de PostgreSQL.
 */
final class RegistroPdo implements RegistroExclusiones
{
    /** Tope de parámetros por consulta de conExclusionActiva (PostgreSQL admite 65535). */
    private const LOTE = 500;

    public function __construct(private PDO $pdo)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function activasDe(int $personaId): array
    {
        return array_map(FilaDeExclusion::hidratar(...), Fila::todas(
            $this->pdo,
            'SELECT ' . FilaDeExclusion::columnas() . " FROM exclusion
              WHERE persona_id = :persona AND estado = 'activa' ORDER BY id",
            ['persona' => $personaId],
        ));
    }

    public function conExclusionActiva(array $personaIds): array
    {
        $excluidas = [];
        foreach (array_chunk(array_values(array_unique($personaIds)), self::LOTE) as $lote) {
            $marcas = implode(', ', array_fill(0, count($lote), '?'));
            $filas = Fila::todas(
                $this->pdo,
                "SELECT DISTINCT persona_id FROM exclusion WHERE estado = 'activa' AND persona_id IN ({$marcas})",
                $lote,
            );
            foreach ($filas as $fila) {
                $excluidas[] = Fila::entero($fila, 'persona_id');
            }
        }

        return $excluidas;
    }

    public function porId(string $id): ?Exclusion
    {
        // Dentro de una transacción se bloquea la fila: dos revisores que actúan a la vez sobre la
        // misma solicitud se turnan, y el segundo ve el estado que dejó el primero.
        $bloqueo = $this->pdo->inTransaction() ? ' FOR UPDATE' : '';
        $fila = Fila::una($this->pdo, 'SELECT ' . FilaDeExclusion::columnas() . ' FROM exclusion WHERE id = :id' . $bloqueo, ['id' => $id]);

        return $fila === null ? null : FilaDeExclusion::hidratar($fila);
    }

    public function insertar(Exclusion $exclusion): void
    {
        $marcas = implode(', ', array_map(static fn (string $c): string => ":{$c}", FilaDeExclusion::COLUMNAS));
        $consulta = $this->pdo->prepare('INSERT INTO exclusion (' . FilaDeExclusion::columnas() . ") VALUES ({$marcas})");
        try {
            $consulta->execute(FilaDeExclusion::valores($exclusion));
        } catch (PDOException $e) {
            // 23505 = unique_violation: o ya hay una solicitud con ese id, o la persona ya tiene una abierta (el índice de la 005).
            if ($e->getCode() === '23505') {
                throw new DomainException(
                    str_contains($e->getMessage(), 'exclusion_una_abierta')
                        ? 'La persona ya tiene una solicitud abierta.'
                        : 'Ya existe una solicitud con ese id.',
                    0,
                    $e
                );
            }
            throw $e;
        }
    }

    public function actualizar(Exclusion $exclusion, Estado $estadoEsperado): void
    {
        // Solo las columnas que una transición cambia, y solo si sigue en el estado que se leyó. El
        // WHERE hace la comprobación y el cambio en un solo paso: no hay hueco entre leer y escribir.
        $cambios = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", FilaDeExclusion::CAMBIABLES));
        $consulta = $this->pdo->prepare("UPDATE exclusion SET {$cambios} WHERE id = :id AND estado = :esperado");
        $consulta->execute(
            array_intersect_key(FilaDeExclusion::valores($exclusion), array_flip(FilaDeExclusion::CAMBIABLES))
            + ['id' => $exclusion->id(), 'esperado' => $estadoEsperado->value]
        );
        if ($consulta->rowCount() !== 1) {
            throw new DomainException('La solicitud no existe o cambió de estado mientras se trabajaba en ella.');
        }
    }
}

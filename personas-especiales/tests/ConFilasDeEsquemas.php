<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;

/**
 * Probar filas contra un esquema: qué valores acepta una columna de lista cerrada y si una fila entra.
 */
trait ConFilasDeEsquemas
{
    /** Lo que una base acepta en una columna de lista cerrada: prueba cada valor del enum y uno que no es de la lista. */
    protected function aceptados(PDO $pdo, string $tabla, string $columna, array $candidatos): array
    {
        $aceptados = [];
        foreach ($candidatos as $valor) {
            $fila = ['motivo' => 'otro', 'solicitante' => 'persona', 'razon' => null, 'prueba' => null, 'estado' => 'pendiente'];
            $fila[$columna] = $valor;
            // Para que la fila sea coherente con su estado: una razón solo existe en una rechazada, y una rechazada la exige.
            if ($columna === 'razon') {
                $fila['estado'] = 'rechazada';
            } elseif ($columna === 'estado') {
                [$fila['prueba'], $fila['razon']] = match ($valor) {
                    'activa', 'revocada' => ['una prueba', null],
                    'rechazada' => [null, 'otra'],
                    default => [null, null],
                };
            }
            if ($this->entra($pdo, $tabla, $fila)) {
                $aceptados[] = (string)$valor;
            }
        }
        sort($aceptados);

        return $aceptados;
    }

    /** @param array<string, string|null> $fila */
    protected function entra(PDO $pdo, string $tabla, array $fila, int $persona = 7): bool
    {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                "INSERT INTO {$tabla} (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
                 VALUES ('x', :persona, :solicitante, :motivo, :prueba, :razon, :estado, '2026-01-10 10:00:00', '2026-01-10 10:00:00')"
            )->execute(['persona' => $persona] + $fila);

            return true;
        } catch (PDOException) {
            return false;
        } finally {
            $pdo->rollBack();
        }
    }
}

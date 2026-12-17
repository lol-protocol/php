<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use PDO;
use Throwable;

/**
 * Una acción dentro de una transacción: todo o nada. Lo que repetían `Gestion` (la solicitud y su evento) y
 * `Migrador` (cada migración y su anotación).
 *
 * @internal
 */
final class Transaccion
{
    /**
     * Abre una transacción, corre la acción y confirma; si la acción falla, deshace y deja pasar el error.
     *
     * @template T
     * @param callable(): T $accion
     * @return T
     */
    public static function en(PDO $pdo, callable $accion): mixed
    {
        $pdo->beginTransaction();
        try {
            $resultado = $accion();
            $pdo->commit();

            return $resultado;
        } catch (Throwable $e) {
            // Un commit que falla puede dejar la transacción abierta o ya cerrada: se mira de nuevo.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Lo mismo, pero si quien llama ya abrió una transacción, la acción se suma a la suya: no abre ni cierra otra.
     *
     * @template T
     * @param callable(): T $accion
     * @return T
     */
    public static function enLaActual(PDO $pdo, callable $accion): mixed
    {
        return $pdo->inTransaction() ? $accion() : self::en($pdo, $accion);
    }
}

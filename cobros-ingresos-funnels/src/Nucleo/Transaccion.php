<?php

declare(strict_types=1);

namespace App\Nucleo;

use PDO;
use Throwable;

/**
 * Correr una operacion dentro de una transaccion, o dentro de un SAVEPOINT si ya hay una abierta. Salio de Database,
 * que conserva transaccion() delegando aca con la conexion compartida.
 */
final class Transaccion
{
    /** Cuantos SAVEPOINT anidados hay abiertos ahora mismo, para darle a cada uno un nombre propio. */
    private static int $savepointsAbiertos = 0;

    /**
     * Corre $operacion dentro de una transaccion de $db y devuelve lo que ella
     * devuelva: o quedan todas sus escrituras o ninguna. Para los flujos que
     * escriben mas de una fila relacionada (ej. anular una boleta y emitir su
     * nota de credito, o cualquier cambio junto con su entrada de auditoria).
     * La excepcion se vuelve a lanzar tras el rollback, para que la maneje el
     * ManejadorDeErrores global.
     *
     * Si ya hay una transaccion abierta -una operacion que llama a otra, o un
     * test que envuelve todo para deshacerlo al final- se anida con un
     * SAVEPOINT en vez de fallar: PDO no admite dos beginTransaction()
     * seguidos. Si la operacion anidada falla, se deshace solo lo suyo y la
     * de afuera decide que hacer con la excepcion.
     *
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    public static function correr(PDO $db, callable $operacion): mixed
    {
        if ($db->inTransaction()) {
            return self::conSavepoint($db, $operacion);
        }

        $db->beginTransaction();
        try {
            $resultado = $operacion();
            $db->commit();
            return $resultado;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * @template T
     * @param callable(): T $operacion
     * @return T
     */
    private static function conSavepoint(PDO $db, callable $operacion): mixed
    {
        $nombre = 'anidada_' . (++self::$savepointsAbiertos);
        $db->exec("SAVEPOINT {$nombre}");
        try {
            $resultado = $operacion();
            $db->exec("RELEASE SAVEPOINT {$nombre}");
            return $resultado;
        } catch (Throwable $e) {
            $db->exec("ROLLBACK TO SAVEPOINT {$nombre}");
            $db->exec("RELEASE SAVEPOINT {$nombre}");
            throw $e;
        } finally {
            self::$savepointsAbiertos--;
        }
    }
}

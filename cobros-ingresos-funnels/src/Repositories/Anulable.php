<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * El soft-delete (UPDATE ... SET anulada = TRUE WHERE id = :id) y el candado de la fila
 * son identicos en boletas y pagos; solo cambia la tabla. La clase que use este trait
 * debe usar tambien Consultas y tener $this->tablaAnulable.
 */
trait Anulable
{
    /**
     * Anula la fila solo si todavia estaba activa y devuelve si fue ESTA
     * llamada la que la anulo.
     *
     * El chequeo va en la misma sentencia que el UPDATE a proposito. Hacerlo
     * antes en PHP ("leer, ver que no esta anulada, anular") deja una ventana
     * entre la lectura y la escritura: en READ COMMITTED dos procesos leen
     * anulada = FALSE y los dos siguen adelante, asi que una boleta terminaba
     * con dos notas de credito -devolviendole la plata al cliente dos veces- y
     * un pago con dos entradas de auditoria. Con el WHERE ... AND NOT anulada,
     * el segundo proceso queda bloqueado en la fila hasta que el primero
     * commitea, reevalua la condicion, no matchea nada y devuelve false, asi
     * el llamador sabe que los efectos de la anulacion ya los aplico otro.
     */
    public function anularSiEstabaActiva(int $id): bool
    {
        return $this->valor(
            "UPDATE {$this->tablaAnulable} SET anulada = TRUE WHERE id = :id AND NOT anulada RETURNING id",
            [':id' => $id]
        ) !== null;
    }

    /**
     * Toma el candado de la fila hasta el fin de la transaccion en curso. Quien valida contra un pago o contra
     * el saldo de una boleta y despues escribe (pagar, editar, anular) lo relee ya con el candado, y asi ve lo que
     * hizo el que llego antes: sin esto dos pagos simultaneos pasaban la validacion de saldo y sobrecobraban, y un
     * pago cargado mientras se anulaba la boleta quedaba fuera de la nota de credito. El candado del pago se toma
     * siempre antes que el de su boleta: el mismo orden en todos los flujos evita que dos operaciones se esperen
     * entre si.
     */
    public function bloquear(int $id): void
    {
        $this->ejecutar("SELECT id FROM {$this->tablaAnulable} WHERE id = :id FOR UPDATE", [':id' => $id]);
    }
}

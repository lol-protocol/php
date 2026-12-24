<?php

declare(strict_types=1);

namespace App\Repositories\Cartera;

use App\Dominio\Dinero;

/** Cuanto se atrasa cada cliente en pagar, de lo que ya pago: la consulta que usa el supuesto del atraso de FlujoDeCajaRepository. */
final class AtrasoHabitual
{
    /** Boletas pagadas completas que hacen falta para saber cuanto se atrasa un cliente: con menos no hay habito, hay azar. */
    public const BOLETAS_MINIMAS_DE_HISTORIAL = 3;

    /**
     * Cuantos dias se atrasa cada cliente en pagar, de lo que ya pago: una fila (cliente_id, dias) por cliente con al
     * menos BOLETAS_MINIMAS_DE_HISTORIAL boletas pagadas completas. Para cada boleta vigente y saldada (su saldo cuenta
     * como cero, Dinero::UN_CENTAVO) el atraso es la fecha de su ultimo pago vigente menos su vencimiento; un pago
     * anticipado cuenta cero y no compensa los atrasos de las demas (no se espera cobrar antes de tiempo). Los dias son
     * el promedio por boleta, redondeado. Una boleta anulada, una con pagos anulados que ya no la saldan o una con saldo
     * no entran: del atraso solo se sabe cuando la boleta termino de pagarse.
     */
    public static function sql(): string
    {
        return 'SELECT cerradas.cliente_id, round(AVG(cerradas.atraso))::int AS dias
                FROM (
                    SELECT b.cliente_id,
                           GREATEST(0, MAX(p.fecha_pago) - b.fecha_vencimiento) AS atraso
                    FROM boletas b
                    JOIN pagos p ON p.boleta_id = b.id AND NOT p.anulada
                    WHERE NOT b.anulada
                    GROUP BY b.id
                    HAVING round(b.monto - SUM(p.monto), 3) <= ' . Dinero::UN_CENTAVO . '
                ) cerradas
                GROUP BY cerradas.cliente_id
                HAVING COUNT(*) >= ' . self::BOLETAS_MINIMAS_DE_HISTORIAL;
    }
}

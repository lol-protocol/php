<?php

declare(strict_types=1);

namespace App\Repositories\POS\Orden;

use App\Support\Nucleo\Tiempo;

/**
 * Changing the state of an order and recording the event.
 *
 * Part of App\Repositories\POS\OrdenRepository (its constants and state): it only holds the methods.
 */
trait Cambios
{
    /**
     * Moves order $ordenId to $estado and anota the step in its history, in one transaction ($numeroGuia, if
     * given, is saved as the shipment's tracking number). Any state may follow any other: whoever runs the shop
     * knows what happened to the parcel, and a wrong step is fixed with another one. Nothing here puts the
     * stock back of an order that is cancelled or returned.
     *
     * @return bool false when there is no such order
     * @throws \InvalidArgumentException when $estado is not one of ESTADOS
     */
    public function cambiarEstado(int $ordenId, string $estado, ?string $detalle = null, ?string $numeroGuia = null): bool
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new \InvalidArgumentException("Estado desconocido: {$estado} (los válidos: " . implode(', ', self::ESTADOS) . ').');
        }

        return $this->db->transaccionConReintento(function () use ($ordenId, $estado, $detalle, $numeroGuia): bool {
            $guia = $numeroGuia === null ? '' : ', numero_guia = ?';
            $params = $numeroGuia === null ? [$estado, $ordenId] : [$estado, $numeroGuia, $ordenId];
            if ($this->db->ejecutar("UPDATE ordenes SET estado = ?{$guia} WHERE id = ?", $params) !== 1) {
                return false;
            }
            $this->agregarEvento($ordenId, $estado, $detalle);

            return true;
        });
    }

    /**
     * Anota un paso de la orden con el número que le toca (1, 2, 3...): dos en el mismo segundo siguen
     * en el orden en que se anotaron, que la hora no distingue (ver la migración 003).
     */
    public function agregarEvento(int $ordenId, string $estado, ?string $detalle = null, ?string $cuando = null): void
    {
        $numero = $this->db->siguienteNumero('orden_eventos', 'orden', ['orden_id' => $ordenId]);
        $this->db->ejecutar(
            'INSERT INTO orden_eventos (orden_id, orden, ocurrido_en, estado, detalle) VALUES (?, ?, ?, ?, ?)',
            [$ordenId, $numero, $cuando ?? Tiempo::marca(), $estado, $detalle]
        );
    }
}

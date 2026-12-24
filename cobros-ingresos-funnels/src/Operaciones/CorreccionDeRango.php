<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Nucleo\Database;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Clientes\RangoDeEdadDeCliente;

/**
 * Corregir a mano el rango de edad de un cliente (CorreccionesDeClienteController::corregirRango): el cambio y su auditoria van en una
 * transaccion. La auditoria dice el tramo de antes y el de despues, sin datos personales.
 */
final class CorreccionDeRango
{
    /** @return string|null el rango que tenia antes, o null si el cliente ya no se puede editar (se anonimizo mientras tanto) */
    public static function corregir(int $id, string $rango): ?string
    {
        return Database::transaccion(static function () use ($id, $rango): ?string {
            $antes = (new RangoDeEdadDeCliente())->corregir($id, $rango);
            if ($antes !== null) {
                AuditoriaRepository::auditar('editar', 'cliente', $id, sprintf('Cliente #%d: rango de edad %s -> %s', $id, $antes, $rango));
            }

            return $antes;
        });
    }
}

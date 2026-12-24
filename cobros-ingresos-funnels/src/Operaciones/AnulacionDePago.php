<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Dominio\ReglasDePago;
use App\Nucleo\Database;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Pagos\PagoRepository;

/**
 * Anular un pago (CorreccionesDePagoController::anular). Atomico por la misma razon que AnulacionDeBoleta, y con el chequeo de
 * "todavia estaba activo" dentro de la propia sentencia: si no, dos anulaciones simultaneas duplican la entrada de
 * auditoria. Con la boleta bloqueada, para que no se cruce con su anulacion: si la nota de credito ya conto este
 * pago, anularlo lo descontaria dos veces (la guarda del controlador solo vio la boleta antes del POST).
 */
final class AnulacionDePago
{
    /**
     * @param array<string, mixed> $pago El pago que leyo el controlador
     * @return bool true si no se pudo porque su boleta ya estaba anulada (la nota de credito ya devolvio lo cobrado)
     */
    public static function anular(int $id, array $pago): bool
    {
        return Database::transaccion(static function () use ($id, $pago): bool {
            $pagoRepo = new PagoRepository();
            $pagoRepo->bloquear($id);
            if ($pago['boleta_id']) {
                $boletaRepo = new BoletaRepository();
                $boletaRepo->bloquear((int) $pago['boleta_id']);
                if (ReglasDePago::boletaAnuladaCongelaElPago($boletaRepo->porId((int) $pago['boleta_id']))) {
                    return true;
                }
            }
            if (!$pagoRepo->anularSiEstabaActiva($id)) {
                return false;
            }
            AuditoriaRepository::auditar('anular', 'pago', $id, sprintf(
                'Pago #%d (%s)',
                $id,
                dinero_en_moneda((float) $pago['monto'], $pago['moneda_codigo'])
            ));

            return false;
        });
    }
}

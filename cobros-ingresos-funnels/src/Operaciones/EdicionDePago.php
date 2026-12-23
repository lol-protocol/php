<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Dominio\ReglasDePago;
use App\Nucleo\Database;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Pagos\PagoRepository;

/**
 * Editar un pago (CorreccionesDePagoController::editar). Relectura bajo candado (pago y despues boleta, el mismo orden que
 * AnulacionDePago): el pago y la boleta que leyo el controlador pueden estar viejos si otro proceso anulo el pago,
 * la boleta o cargo otro pago mientras tanto.
 */
final class EdicionDePago
{
    /** @return string|null El mensaje para el formulario, o null si quedo editado */
    public static function editar(int $id, float $monto, string $fechaPago, string $metodo): ?string
    {
        return Database::transaccion(static function () use ($id, $monto, $fechaPago, $metodo): ?string {
            $pagoRepo = new PagoRepository();
            $pagoRepo->bloquear($id);
            $pago = $pagoRepo->porId($id);
            if ($pago === null) {
                return 'El pago ya no existe.';
            }
            $boletaRepo = new BoletaRepository();
            if ($pago['boleta_id']) {
                $boletaRepo->bloquear((int) $pago['boleta_id']);
            }
            $boleta = $pago['boleta_id'] ? $boletaRepo->porId((int) $pago['boleta_id']) : null;

            if ($pago['anulada'] || ReglasDePago::boletaAnuladaCongelaElPago($boleta)) {
                return 'El pago o su boleta fueron anulados mientras lo editabas.';
            } elseif (($errorDeCampos = ReglasDePago::errorDeLosCampos($fechaPago, $metodo, $monto, $pago['moneda_codigo'])) !== null) {
                return $errorDeCampos;
            } elseif ($boleta !== null && ($errorContraLaBoleta = ReglasDePago::errorContraLaBoleta($fechaPago, $monto, $boleta, (float) $pago['monto'])) !== null) {
                return $errorContraLaBoleta;
            }

            $antes = dinero_en_moneda((float) $pago['monto'], $pago['moneda_codigo']) . " ({$pago['metodo']})";
            $despues = dinero_en_moneda($monto, $pago['moneda_codigo']) . " ({$metodo})";
            $pagoRepo->actualizar($id, ['monto' => $monto, 'fecha_pago' => $fechaPago, 'metodo' => $metodo]);
            AuditoriaRepository::auditar('editar', 'pago', $id, sprintf('Pago #%d: %s -> %s', $id, $antes, $despues));

            return null;
        });
    }
}

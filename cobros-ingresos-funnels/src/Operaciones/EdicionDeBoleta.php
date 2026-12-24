<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Dominio\ReglasDeBoleta;
use App\Nucleo\Database;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Boletas\BoletaRepository;

/**
 * Editar una boleta (CorreccionesDeBoletaController::editar), bajo candado: pagado, primer_pago y anulada pueden haber cambiado
 * desde la lectura del controlador (un pago nuevo haria que el monto quede por debajo de lo cobrado sin que la
 * validacion lo vea).
 */
final class EdicionDeBoleta
{
    /** @return string|null El mensaje para el formulario, o null si quedo editada */
    public static function editar(int $id, string $concepto, float $monto, string $fechaEmision, string $fechaVencimiento): ?string
    {
        return Database::transaccion(static function () use ($id, $concepto, $monto, $fechaEmision, $fechaVencimiento): ?string {
            $boletaRepo = new BoletaRepository();
            $boletaRepo->bloquear($id);
            $boleta = $boletaRepo->porId($id);

            if ($boleta === null || $boleta['anulada']) {
                return 'La boleta fue anulada mientras la editabas.';
            } elseif (($errorDeCampos = ReglasDeBoleta::errorDeLosCampos($concepto, $monto, $fechaEmision, $fechaVencimiento, $boleta['moneda_codigo'])) !== null) {
                return $errorDeCampos;
            } elseif (!ReglasDeBoleta::montoCubreLoYaCobrado($monto, $boleta)) {
                return 'El monto no puede ser menor a lo ya cobrado (' . dinero_en_moneda((float) $boleta['pagado'], $boleta['moneda_codigo']) . ').';
            } elseif (!ReglasDeBoleta::emisionNoPosteriorAlPrimerPago($fechaEmision, $boleta)) {
                return 'La emisión no puede ser posterior al primer pago de la boleta (' . $boleta['primer_pago'] . ').';
            }

            $antes = sprintf('"%s" %s', $boleta['concepto'], dinero_en_moneda((float) $boleta['monto'], $boleta['moneda_codigo']));
            $despues = sprintf('"%s" %s', $concepto, dinero_en_moneda($monto, $boleta['moneda_codigo']));
            $boletaRepo->actualizar($id, [
                'concepto' => $concepto,
                'monto' => $monto,
                'fecha_emision' => $fechaEmision,
                'fecha_vencimiento' => $fechaVencimiento,
            ]);
            AuditoriaRepository::auditar('editar', 'boleta', $id, sprintf('Boleta #%d: %s -> %s', $id, $antes, $despues));

            return null;
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Dominio\Dinero;
use App\Nucleo\Database;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Notas\NotaCreditoRepository;
use LogicException;

/**
 * Anular una boleta (CorreccionesDeBoletaController::anular). Atomico: la boleta no puede quedar anulada sin su nota de credito,
 * porque la guarda de idempotencia impediria reintentar. Y el "todavia estaba activa" se resuelve en la propia
 * sentencia de anulacion, no con la boleta que leyo el controlador: dos anulaciones simultaneas pasaban las dos y
 * emitian dos notas de credito.
 */
final class AnulacionDeBoleta
{
    public static function anular(int $id): void
    {
        Database::transaccion(static function () use ($id): void {
            $boletaRepo = new BoletaRepository();
            if (!$boletaRepo->anularSiEstabaActiva($id)) {
                return;
            }
            // Relectura con la fila ya bloqueada por esta transaccion,
            // para que la nota salga por lo efectivamente cobrado y no
            // por el 'pagado' que se leyo antes de tomar el candado.
            $boleta = $boletaRepo->porId($id);
            if ($boleta === null) {
                throw new LogicException("La boleta #{$id} se acaba de anular y ya no se encuentra.");
            }
            AuditoriaRepository::auditar('anular', 'boleta', $id, sprintf(
                'Boleta #%d ("%s", %s)',
                $id,
                $boleta['concepto'],
                dinero_en_moneda((float) $boleta['monto'], $boleta['moneda_codigo'])
            ));
            self::emitirNotaDeCredito($boleta);
        });
    }

    /**
     * Al anular una boleta que ya tenia pagos, los pagos no se tocan (la plata entro de verdad y tiene que seguir en
     * el historial de caja): se emite una nota de credito por lo cobrado, que los reportes restan para que el neto cierre.
     *
     * @param array<string, mixed> $boleta
     */
    private static function emitirNotaDeCredito(array $boleta): void
    {
        $pagado = (float) $boleta['pagado'];
        if (Dinero::cuentaComoCero($pagado)) {
            return;
        }

        $notaId = (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta['id'],
            'cliente_id' => $boleta['cliente_id'],
            'monto' => $pagado,
            'moneda_codigo' => $boleta['moneda_codigo'],
            'fecha' => date('Y-m-d'),
            'motivo' => sprintf('Anulación de la boleta #%d ("%s")', $boleta['id'], $boleta['concepto']),
        ]);

        AuditoriaRepository::auditar('crear', 'nota_credito', $notaId, sprintf(
            'Nota de crédito #%d por %s (boleta #%d anulada con pagos)',
            $notaId,
            dinero_en_moneda($pagado, $boleta['moneda_codigo']),
            $boleta['id']
        ));
    }
}

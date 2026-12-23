<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dominio\ReglasDePago;
use App\Http\Peticion;
use App\Operaciones\AnulacionDePago;
use App\Operaciones\EdicionDePago;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Repositories\Pagos\PagoRepository;
use App\Vista\View;

/** Las correcciones sobre un pago que ya existe: editarlo y anularlo. */
final class CorreccionesDePagoController
{
    /** Por que no se anula un pago cuya boleta ya se anulo: la nota de credito ya devolvio lo cobrado. */
    private const NO_SE_ANULA_UN_PAGO_DE_BOLETA_ANULADA = 'La boleta de este pago está anulada y ya tiene su nota de crédito: anularlo descontaría la plata dos veces.';

    public function editar(): void
    {
        $id = Peticion::id();
        $pago = (new PagoRepository())->porId($id);
        if (Peticion::abortarSiNoExiste($pago, 'Pago no encontrado.')) {
            return;
        }
        if (Peticion::abortarSiConflicto($pago['anulada'], 'El pago está anulado y no se puede editar.')) {
            return;
        }

        if (Peticion::abortarSiConflicto(
            self::suBoletaEstaAnulada($pago),
            'La boleta de este pago está anulada y ya tiene su nota de crédito: editarlo descuadraría la devolución.'
        )) {
            return;
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $monto = Peticion::monto('monto', MonedaRepository::decimales($pago['moneda_codigo']));
            $fechaPago = (string) ($_POST['fecha_pago'] ?? '');
            $metodo = (string) ($_POST['metodo'] ?? '');

            $resultado = EdicionDePago::editar($id, $monto, $fechaPago, $metodo);

            if ($resultado === null) {
                Peticion::redirigir('?page=pagos&editado=' . $id);
            }
            $error = $resultado;
            $pago = array_merge($pago, ['monto' => $monto, 'fecha_pago' => $fechaPago, 'metodo' => $metodo]);
        }

        View::render('pagos/edicion', [
            'pago' => $pago,
            'error' => $error,
            'activePage' => 'pagos',
            'titulo' => 'Editar pago',
        ]);
    }

    public function anular(): void
    {
        $id = Peticion::id();
        $pago = (new PagoRepository())->porId($id);
        if (Peticion::abortarSiNoExiste($pago, 'Pago no encontrado.')) {
            return;
        }

        if (Peticion::abortarSiConflicto(
            self::suBoletaEstaAnulada($pago),
            self::NO_SE_ANULA_UN_PAGO_DE_BOLETA_ANULADA
        )) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $congelado = AnulacionDePago::anular($id, $pago);
            if (Peticion::abortarSiConflicto($congelado, self::NO_SE_ANULA_UN_PAGO_DE_BOLETA_ANULADA)) {
                return;
            }
            Peticion::redirigir('?page=pagos&anulado=' . $id);
        }

        View::render('pagos/anulacion', [
            'pago' => $pago,
            'activePage' => 'pagos',
            'titulo' => 'Anular pago',
        ]);
    }

    /** @param array<string, mixed> $pago */
    private static function suBoletaEstaAnulada(array $pago): bool
    {
        $boleta = $pago['boleta_id'] ? (new BoletaRepository())->porId($pago['boleta_id']) : null;

        return ReglasDePago::boletaAnuladaCongelaElPago($boleta);
    }
}

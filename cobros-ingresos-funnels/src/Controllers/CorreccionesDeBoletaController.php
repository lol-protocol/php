<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Peticion;
use App\Operaciones\AnulacionDeBoleta;
use App\Operaciones\EdicionDeBoleta;
use App\Repositories\BoletaRepository;
use App\Repositories\MonedaRepository;
use App\Vista\View;

/** Corregir una boleta que ya existe: editarla y anularla. La lista, el CSV y el alta estan en BoletasController. */
final class CorreccionesDeBoletaController
{
    public function editar(): void
    {
        $id = Peticion::id();
        $boletaRepo = new BoletaRepository();
        $boleta = $boletaRepo->porId($id);
        if (Peticion::abortarSiNoExiste($boleta, 'Boleta no encontrada.')) {
            return;
        }
        if (Peticion::abortarSiConflicto($boleta['anulada'], 'La boleta está anulada y no se puede editar.')) {
            return;
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $concepto = trim((string) ($_POST['concepto'] ?? ''));
            $monto = Peticion::monto('monto', MonedaRepository::decimales($boleta['moneda_codigo']));
            $fechaEmision = (string) ($_POST['fecha_emision'] ?? '');
            $fechaVencimiento = (string) ($_POST['fecha_vencimiento'] ?? '');

            $resultado = EdicionDeBoleta::editar($id, $concepto, $monto, $fechaEmision, $fechaVencimiento);

            if ($resultado === null) {
                Peticion::redirigir('?page=cobros&editada=' . $id);
            }
            $error = $resultado;
            $boleta = array_merge($boleta, [
                'concepto' => $concepto,
                'monto' => $monto,
                'fecha_emision' => $fechaEmision,
                'fecha_vencimiento' => $fechaVencimiento,
            ]);
        }

        View::render('boletas/edicion', [
            'boleta' => $boleta,
            'error' => $error,
            'activePage' => 'cobros',
            'titulo' => 'Editar boleta',
        ]);
    }

    public function anular(): void
    {
        $id = Peticion::id();
        $boletaRepo = new BoletaRepository();
        $boleta = $boletaRepo->porId($id);
        if (Peticion::abortarSiNoExiste($boleta, 'Boleta no encontrada.')) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            AnulacionDeBoleta::anular($id);
            Peticion::redirigir('?page=cobros&anulada=' . $id);
        }

        View::render('boletas/anulacion', [
            'boleta' => $boleta,
            'activePage' => 'cobros',
            'titulo' => 'Anular boleta',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Exportaciones\CsvDeNotasDeCredito;
use App\Http\Descarga;
use App\Consulta\Filtros;
use App\Vista\Paginacion;
use App\Http\Peticion;
use App\Operaciones\DevolucionDeNota;
use App\Repositories\Reportes\DevolucionesEnReportes;
use App\Repositories\Notas\ListadoDeNotas;
use App\Repositories\Notas\NotaCreditoRepository;
use App\Vista\View;

/**
 * Las notas de credito (devoluciones a clientes) y el registro de cuando se
 * devolvio la plata. Las notas no se crean aca: las emite CorreccionesDeBoletaController al
 * anular una boleta que ya tenia pagos.
 */
final class NotasCreditoController
{
    public function index(): void
    {
        $avisos = Avisos::confirmaciones('notas');
        $estado = Filtros::opcion('estado', NotaCreditoRepository::ESTADOS);   // sin pedido, el primero: 'pendientes'
        if (Filtros::opcionInexistente('estado', NotaCreditoRepository::ESTADOS)) {
            $avisos[] = Avisos::atencion('El estado pedido no existe; se muestran las notas pendientes de devolver.');
        }

        $listado = (new ListadoDeNotas())->pagina($estado, Paginacion::pagina());

        View::render('notas/listado', [
            'avisos' => $avisos,
            'estado' => $estado,
            'resumen' => (new DevolucionesEnReportes())->pendientes(),
            'notas' => $listado['filas'],
            'totalNotas' => $listado['total'],
            'totalPaginas' => $listado['totalPaginas'],
            'pagina' => $listado['pagina'],
            'activePage' => 'notas',
            'titulo' => 'Notas de crédito',
        ]);
    }

    /**
     * Descarga como CSV TODAS las notas que la pantalla mostraria con su estado (no solo la pagina que
     * se ve). Un estado que no existe cae en el de por defecto, como en la pantalla, pero sin avisos.
     */
    public function exportar(): void
    {
        $estado = Filtros::opcion('estado', NotaCreditoRepository::ESTADOS);

        Descarga::csv(
            CsvDeNotasDeCredito::NOMBRE,
            CsvDeNotasDeCredito::CABECERA,
            CsvDeNotasDeCredito::filas((new ListadoDeNotas())->exportar($estado))
        );
    }

    /** Anota el dia en que se le devolvio la plata al cliente por una nota. */
    public function devolver(): void
    {
        $id = Peticion::id();
        $nota = (new NotaCreditoRepository())->porId($id);
        if (Peticion::abortarSiNoExiste($nota, 'Nota de crédito no encontrada.')) {
            return;
        }

        $hoy = date('Y-m-d');
        $fecha = $hoy;
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fecha = (string) ($_POST['fecha_devolucion'] ?? '');
            $error = DevolucionDeNota::registrar($id, $fecha, $hoy);
            if ($error === null) {
                Peticion::redirigir('?page=notas&devuelta=' . $id);
            }
        }

        View::render('notas/devolucion', [
            'nota' => $nota,
            'fecha' => $fecha,
            'hoy' => $hoy,
            'error' => $error,
            'activePage' => 'notas',
            'titulo' => 'Registrar devolución',
        ]);
    }
}

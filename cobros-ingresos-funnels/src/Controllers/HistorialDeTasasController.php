<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exportaciones\CsvDeTasas;
use App\Vista\Avisos;
use App\Http\Descarga;
use App\Consulta\Filtros;
use App\Vista\Paginacion;
use App\Repositories\Catalogos\HistorialDeTasasRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Vista\View;

/**
 * Las tasas de cambio: sin ?moneda=, una fila por moneda con su tasa de hoy y cuanto cambio en 30 dias; con ella,
 * el historial de esa moneda, paginado. Solo lee: las tasas las carga bin/actualizar_tasas.php.
 */
final class HistorialDeTasasController
{
    public function index(): void
    {
        $repo = new HistorialDeTasasRepository();
        $monedas = $repo->monedas();
        $avisos = [];

        $moneda = Filtros::opcion('moneda', $monedas, '');
        if (Filtros::opcionInexistente('moneda', $monedas)) {
            $avisos[] = Avisos::atencion('La moneda pedida no existe; se muestran todas.');
        }

        $datos = [
            'avisos' => $avisos,
            'monedas' => $monedas,
            'moneda' => $moneda,
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'activePage' => 'tasas',
            'titulo' => 'Tasas de cambio',
        ];

        if ($moneda === '') {
            View::render('tasas/resumen', $datos + [
                'filas' => $repo->resumen(),
                'dias' => HistorialDeTasasRepository::DIAS_DEL_RESUMEN,
            ]);

            return;
        }

        $pagina = $repo->deLaMoneda($moneda, Paginacion::pagina());
        View::render('tasas/historial', $datos + [
            'filas' => $pagina['filas'],
            'total' => $pagina['total'],
            'pagina' => $pagina['pagina'],
            'totalPaginas' => $pagina['totalPaginas'],
        ]);
    }

    /**
     * Descarga en CSV lo que la pantalla muestra: sin ?moneda=, el resumen de todas; con ella, TODO el historial de
     * esa moneda, no solo la pagina que se ve. Una moneda que no existe cae en el resumen, como en la pantalla pero
     * sin aviso. Las tasas van como numeros con sus decimales (ocho el valor en dolares, que es como se guarda, seis
     * las unidades por dolar), y la fecha de una tasa de ejemplo como «de ejemplo», igual que en la pantalla.
     */
    public function exportar(): void
    {
        $repo = new HistorialDeTasasRepository();
        $moneda = Filtros::opcion('moneda', $repo->monedas(), '');

        if ($moneda === '') {
            Descarga::csv(CsvDeTasas::NOMBRE_DEL_RESUMEN, CsvDeTasas::CABECERA_DEL_RESUMEN, CsvDeTasas::filasDelResumen($repo->resumen()));

            return;
        }

        // $moneda es una clave del catalogo (Filtros::opcion la valida), nunca texto de la URL: va en el nombre del archivo.
        Descarga::csv(CsvDeTasas::NOMBRE_DEL_HISTORIAL . $moneda, CsvDeTasas::CABECERA_DEL_HISTORIAL, CsvDeTasas::filasDelHistorial($repo->exportarHistorial($moneda)));
    }
}

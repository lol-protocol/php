<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exportaciones\CsvDeCohortes;
use App\Http\Descarga;
use App\Consulta\FiltroDePeriodo;
use App\Repositories\Funnel\FunnelRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Repositories\Reportes\SegmentacionRepository;
use App\Vista\View;

final class CohortesController
{
    public function index(): void
    {
        $filtros = FiltroDePeriodo::rangoActivo();
        ['desde' => $desde, 'hasta' => $hasta] = $filtros;

        View::render('cohortes/conversion_y_ltv', $filtros + [
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'cohortes' => (new FunnelRepository())->cohortes($desde, $hasta),
            'ltvPorCohorte' => (new SegmentacionRepository())->ltvPorCohorte(),
            'activePage' => 'cohortes',
            'titulo' => 'Cohortes de conversión',
        ]);
    }

    /**
     * Descarga en CSV la conversion acumulada por cohorte del periodo de la URL: cuantos visitantes de cada mes llegaron a cliente en el mismo
     * mes y dentro de 1, 2 y 3 meses (conteos, no porcentajes: la planilla los divide). Los encabezados no empiezan con «+»: EscritorCsv le antepone un apostrofe a lo que parece una formula. El mes sale en ISO (2026-06), que una planilla
     * ordena, y «Meses cerrados» dice cuantos meses pasaron desde esa cohorte: una columna es definitiva solo si son mas que su ventana (el
     * asterisco de la pantalla). No incluye el LTV por cohorte de alta, que es otra tabla con otro criterio.
     */
    public function exportar(): void
    {
        ['desde' => $desde, 'hasta' => $hasta] = FiltroDePeriodo::rangoActivo();

        Descarga::csv(
            CsvDeCohortes::NOMBRE,
            CsvDeCohortes::CABECERA,
            CsvDeCohortes::filas((new FunnelRepository())->cohortes($desde, $hasta))
        );
    }
}

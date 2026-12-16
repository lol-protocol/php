<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Descarga;
use App\Consulta\FiltroDePeriodo;
use App\Repositories\FunnelRepository;
use App\Repositories\MonedaRepository;
use App\Repositories\SegmentacionRepository;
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
            'cohortes-de-conversion',
            ['Cohorte', 'Visitantes', 'Mismo mes', 'En 1 mes', 'En 2 meses', 'En 3 meses', 'Meses cerrados'],
            self::filasParaExportar((new FunnelRepository())->cohortes($desde, $hasta))
        );
    }

    /**
     * @param array<int, array<string, mixed>> $cohortes las filas de FunnelRepository::cohortes()
     * @return list<list<string|int>>
     */
    public static function filasParaExportar(array $cohortes): array
    {
        return array_values(array_map(
            static fn (array $f): array => [
                (string) $f['cohorte'], (int) $f['total'], (int) $f['m0'], (int) $f['m1'], (int) $f['m2'], (int) $f['m3'], (int) $f['meses_cerrados'],
            ],
            $cohortes
        ));
    }
}

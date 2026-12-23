<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Consulta\FiltroDePeriodo;
use App\Consulta\RangosDeFechas;
use App\Repositories\Cartera\CarteraAbierta;
use App\Repositories\Funnel\FunnelRepository;
use App\Repositories\Reportes\IngresosYCobrosRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Repositories\Reportes\DevolucionesEnReportes;
use App\Repositories\Reportes\SegmentacionRepository;
use App\Vista\View;

final class DashboardController
{
    public function index(): void
    {
        $filtros = FiltroDePeriodo::rangoActivo();
        ['desde' => $desde, 'hasta' => $hasta] = $filtros;

        $ingresosRepo = new IngresosYCobrosRepository();
        $funnelRepo = new FunnelRepository();
        $segmentacionRepo = new SegmentacionRepository();

        $ingresos = $ingresosRepo->ingresosPorMes($desde, $hasta);
        $cobros = $ingresosRepo->cobrosPorMes($desde, $hasta);
        $serieMensual = self::combinarPorMes($ingresos, $cobros);
        $antiguedad = (new CarteraAbierta())->carteraPorAntiguedad();

        [$desdeAnt, $hastaAnt] = RangosDeFechas::rangoAnterior($desde, $hasta);
        [$desdeAnio, $hastaAnio] = RangosDeFechas::rangoAnioAnterior($desde, $hasta);
        $segmentacion = $segmentacionRepo->topPorDimensiones();

        View::render('dashboard/panel', $filtros + [
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'kpis' => $ingresosRepo->kpis($desde, $hasta),
            'kpisAnterior' => $ingresosRepo->kpis($desdeAnt, $hastaAnt),
            'kpisAnioAnterior' => $ingresosRepo->kpis($desdeAnio, $hastaAnio),
            'antiguedad' => $antiguedad,
            'carteraPendiente' => array_sum($antiguedad),
            'devolucionesPendientes' => (new DevolucionesEnReportes())->pendientes(),
            'serieMensual' => $serieMensual,
            'funnelResumen' => $funnelRepo->resumenEtapas($desde, $hasta),
            'segmentacion' => [
                'País' => $segmentacion['pais'],
                'Ciudad' => $segmentacion['ciudad'],
                'Idioma' => $segmentacion['idioma'],
                'Género' => $segmentacion['genero'],
                'Rango de edad' => $segmentacion['rango_edad'],
            ],
            'activePage' => 'dashboard',
            'titulo' => 'Dashboard',
        ]);
    }

    private static function combinarPorMes(array $ingresos, array $cobros): array
    {
        $porMes = [];
        foreach ($ingresos as $fila) {
            $porMes[$fila['mes']]['ingresos'] = (float) $fila['total'];
        }
        foreach ($cobros as $fila) {
            $porMes[$fila['mes']]['cobros'] = (float) $fila['total'];
        }
        ksort($porMes);

        $resultado = [];
        foreach ($porMes as $mes => $valores) {
            $resultado[] = [
                'mes' => $mes,
                'ingresos' => $valores['ingresos'] ?? 0.0,
                'cobros' => $valores['cobros'] ?? 0.0,
            ];
        }
        return $resultado;
    }
}

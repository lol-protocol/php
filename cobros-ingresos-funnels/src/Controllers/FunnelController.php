<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Descarga;
use App\Vista\Etiquetas;
use App\Consulta\FiltroDePeriodo;
use App\Repositories\Funnel\ConversionPorDimension;
use App\Repositories\Funnel\FunnelRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Vista\View;

final class FunnelController
{
    public function index(): void
    {
        $filtros = FiltroDePeriodo::rangoActivo();
        ['desde' => $desde, 'hasta' => $hasta] = $filtros;

        $funnelRepo = new FunnelRepository();
        $conversion = new ConversionPorDimension();

        View::render('funnel/conversion', $filtros + [
            'resumen' => $funnelRepo->resumenEtapas($desde, $hasta),
            'porCanal' => $conversion->porCanal($desde, $hasta),
            'ingresosPorCanal' => $funnelRepo->ingresosPorCanal($desde, $hasta),
            'clientesSinRecorrido' => $funnelRepo->clientesSinRecorrido(),
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'porPais' => $conversion->porPais($desde, $hasta),
            'porGenero' => $conversion->porGenero($desde, $hasta),
            'porRangoEdad' => $conversion->porRangoEdad($desde, $hasta),
            'serieMensual' => $funnelRepo->serieMensual($desde, $hasta),
            'tiempoPromedioConversion' => $funnelRepo->tiempoPromedioConversionDias($desde, $hasta),
            'activePage' => 'funnel',
            'titulo' => 'Funnel de conversión',
        ]);
    }

    /**
     * Descarga en CSV los ingresos por canal de adquisicion del periodo de la URL (el mismo de la pantalla; un periodo que no existe cae en
     * el de por defecto, sin aviso). Una fila por canal y una de «Todos los canales» al final (como la pantalla): los visitantes de un canal no estan en otro, asi que se suman.
     * Los importes van como numeros en dolares con dos decimales; el LTV y lo cobrado por visitante quedan vacios si no hay con quien
     * calcularlos (ningun cliente enlazado, o ningun visitante).
     */
    public function exportar(): void
    {
        ['desde' => $desde, 'hasta' => $hasta] = FiltroDePeriodo::rangoActivo();
        $ingresos = (new FunnelRepository())->ingresosPorCanal($desde, $hasta);

        Descarga::csv(
            'ingresos-por-canal',
            ['Canal', 'Visitantes', 'Clientes', 'Clientes con enlace', 'Cobrado USD', 'LTV por cliente USD', 'Cobrado por visitante USD'],
            array_map(
                static fn (array $f): array => [
                    $f['etiqueta'] === null ? 'Todos los canales' : Etiquetas::canal($f['etiqueta']),
                    $f['visitantes'],
                    $f['clientes'],
                    $f['con_cliente'],
                    $f['cobrado_usd'],
                    $f['ltv_usd'],
                    $f['por_visitante_usd'],
                ],
                $ingresos['filas'] === [] ? [] : [...$ingresos['filas'], $ingresos['total']]
            )
        );
    }
}

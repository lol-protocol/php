<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Exportaciones\CsvDeFlujoDeCaja;
use App\Http\Descarga;
use App\Consulta\Filtros;
use App\Repositories\Cartera\FlujoDeCajaRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Vista\View;

/** El flujo de caja esperado: cuanto deberia entrar cada mes de lo que falta cobrar, segun su vencimiento y el atraso habitual de cada cliente. Solo lee. */
final class FlujoDeCajaController
{
    public function index(): void
    {
        $avisos = [];
        $meses = (int) Filtros::opcion('meses', FlujoDeCajaRepository::HORIZONTES, (string) FlujoDeCajaRepository::MESES_POR_DEFECTO);
        if (Filtros::opcionInexistente('meses', FlujoDeCajaRepository::HORIZONTES)) {
            $avisos[] = Avisos::atencion('El horizonte pedido no existe; se muestran los próximos ' . FlujoDeCajaRepository::MESES_POR_DEFECTO . ' meses.');
        }

        $supuesto = Filtros::opcion('supuesto', FlujoDeCajaRepository::SUPUESTOS, FlujoDeCajaRepository::SUPUESTO_POR_DEFECTO);
        if (Filtros::opcionInexistente('supuesto', FlujoDeCajaRepository::SUPUESTOS)) {
            $avisos[] = Avisos::atencion('El supuesto pedido no existe; se usa «' . FlujoDeCajaRepository::SUPUESTOS[FlujoDeCajaRepository::SUPUESTO_POR_DEFECTO] . '».');
        }

        $cubetas = (new FlujoDeCajaRepository())->cubetas($meses, $supuesto);

        View::render('flujo/esperado', [
            'avisos' => $avisos,
            'meses' => $meses,
            'supuesto' => $supuesto,
            'cubetas' => $cubetas,
            'totales' => FlujoDeCajaRepository::totales($cubetas),
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'activePage' => 'flujo',
            'titulo' => 'Flujo de caja esperado',
        ]);
    }

    /**
     * Descarga en CSV las filas que la pantalla muestra con el horizonte y el supuesto de la URL (un valor que no existe
     * cae en el de por defecto, como en la pantalla pero sin aviso). El vencimiento sale como «Ya vencido», «Más adelante» o el
     * mes en ISO (2026-11), que una planilla ordena; los saldos van como numeros, con los dos decimales del dolar.
     * No lleva una fila de totales: los clientes de una fila se repiten en otra y no se pueden sumar.
     */
    public function exportar(): void
    {
        $meses = (int) Filtros::opcion('meses', FlujoDeCajaRepository::HORIZONTES, (string) FlujoDeCajaRepository::MESES_POR_DEFECTO);
        $supuesto = Filtros::opcion('supuesto', FlujoDeCajaRepository::SUPUESTOS, FlujoDeCajaRepository::SUPUESTO_POR_DEFECTO);

        Descarga::csv(
            CsvDeFlujoDeCaja::NOMBRE,
            CsvDeFlujoDeCaja::CABECERA,
            CsvDeFlujoDeCaja::filas((new FlujoDeCajaRepository())->cubetas($meses, $supuesto))
        );
    }
}

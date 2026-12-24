<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Exportaciones\CsvDeCobranza;
use App\Http\Descarga;
use App\Consulta\Filtros;
use App\Vista\Paginacion;
use App\Repositories\Cartera\CobranzaRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Vista\View;

/** La lista de cobranza: a quien hay que reclamarle, cuanto y desde cuando. Solo lee. */
final class CobranzaController
{
    public function index(): void
    {
        $avisos = [];
        $alcance = Filtros::opcion('alcance', CobranzaRepository::ALCANCES);
        $orden = Filtros::opcion('orden', CobranzaRepository::ORDENES);
        if (Filtros::opcionInexistente('alcance', CobranzaRepository::ALCANCES)) {
            $avisos[] = Avisos::atencion('El alcance pedido no existe; se muestran los clientes con saldo vencido.');
        }
        if (Filtros::opcionInexistente('orden', CobranzaRepository::ORDENES)) {
            $avisos[] = Avisos::atencion('El orden pedido no existe; se ordena por mayor monto vencido.');
        }

        $repo = new CobranzaRepository();
        $listado = $repo->listado($alcance, $orden, Paginacion::pagina());

        View::render('cobranza/lista', [
            'avisos' => $avisos,
            'alcance' => $alcance,
            'orden' => $orden,
            'resumen' => $repo->resumen(),
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'clientes' => $listado['filas'],
            'totalClientes' => $listado['total'],
            'totalPaginas' => $listado['totalPaginas'],
            'pagina' => $listado['pagina'],
            'activePage' => 'cobranza',
            'titulo' => 'Cobranza',
        ]);
    }

    /**
     * Descarga en CSV TODOS los clientes que la lista mostraria con el alcance y el orden de
     * la URL, no solo la pagina que se ve. Un valor invalido cae en el de por defecto como
     * en la pantalla, pero sin avisos.
     */
    public function exportar(): void
    {
        $alcance = Filtros::opcion('alcance', CobranzaRepository::ALCANCES);
        $orden = Filtros::opcion('orden', CobranzaRepository::ORDENES);

        Descarga::csv(
            CsvDeCobranza::NOMBRE,
            CsvDeCobranza::CABECERA,
            CsvDeCobranza::filas((new CobranzaRepository())->exportar($alcance, $orden))
        );
    }
}

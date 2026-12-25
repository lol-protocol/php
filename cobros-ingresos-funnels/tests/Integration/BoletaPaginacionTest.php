<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;

/** La paginación del listado de boletas: sin duplicar ni perder filas, y sin salirse de las páginas que existen. */
final class BoletaPaginacionTest extends BoletaRepositoryTestCase
{
    public function testPaginacionDevuelveComoMaximoElTamanioDePaginaYRespetaElTotal(): void
    {
        $repo = new BoletaRepository();
        $listado = $repo->listado('2000-01-01', '2100-01-01', null, null, 1);

        self::assertGreaterThan(1, $listado['totalPaginas'], 'el seed tiene que dar mas de una pagina de boletas para que esta prueba pruebe algo');

        // Se recorren todas las paginas: cada una trae como maximo POR_PAGINA
        // filas y, juntas, tienen exactamente el total, sin repetir ninguna.
        $ids = [];
        for ($pagina = 1; $pagina <= $listado['totalPaginas']; $pagina++) {
            $filas = $repo->listado('2000-01-01', '2100-01-01', null, null, $pagina)['filas'];
            self::assertLessThanOrEqual(\App\Vista\Paginacion::POR_PAGINA, count($filas));
            array_push($ids, ...array_column($filas, 'id'));
        }

        self::assertCount($listado['total'], $ids, 'las paginas, juntas, tienen exactamente el total de filas');
        self::assertSame($ids, array_values(array_unique($ids)), 'ninguna fila aparece en dos paginas');
    }

    /**
     * Reproduce a proposito el escenario que antes rompia la paginacion: un
     * grupo de filas empatadas en fecha_emision (la columna de ORDER BY) que
     * cruza el borde entre pagina 1 y pagina 2. Sin un desempate deterministico
     * (id), Postgres puede ordenar ese empate distinto en cada ejecucion y
     * una misma fila aparece en las dos paginas (o en ninguna).
     */
    public function testPaginacionNoDuplicaNiPierdeFilasCuandoHayEmpateEnLaFechaDeCorte(): void
    {
        $cliente = $this->clienteUno();

        $fechaFija = '1901-01-01';
        $cantidad = \App\Vista\Paginacion::POR_PAGINA + 5;
        $repo = new BoletaRepository();
        for ($i = 0; $i < $cantidad; $i++) {
            $this->crearBoleta($cliente, $fechaFija, $fechaFija, concepto: 'Test empate paginacion');
        }

        $pagina1 = $repo->listado($fechaFija, $fechaFija, null, null, 1);
        $pagina2 = $repo->listado($fechaFija, $fechaFija, null, null, 2);

        self::assertSame($cantidad, $pagina1['total']);
        $idsPagina1 = array_column($pagina1['filas'], 'id');
        $idsPagina2 = array_column($pagina2['filas'], 'id');

        self::assertEmpty(array_intersect($idsPagina1, $idsPagina2), 'la misma fila no debe aparecer en dos paginas distintas');
        self::assertCount($cantidad, array_unique(array_merge($idsPagina1, $idsPagina2)), 'entre ambas paginas no se debe perder ninguna fila');
    }

    public function testListadoSinFiltroDeEstadoPaginaEnSqlYElTotalCoincideConUnaCuentaIndependiente(): void
    {
        // Sin filtro de estado, listado() pagina con LIMIT/OFFSET en SQL en
        // vez de traer todo a PHP; esto confirma que el total que devuelve
        // coincide con una cuenta hecha aparte, directo contra la base.
        $repo = new BoletaRepository();
        $listado = $repo->listado('2000-01-01', '2100-01-01', null, null, 1);

        $totalIndependiente = (int) Database::connection()->query(
            "SELECT COUNT(*) FROM boletas WHERE fecha_emision BETWEEN '2000-01-01' AND '2100-01-01'"
        )->fetchColumn();

        self::assertSame($totalIndependiente, $listado['total']);
    }

    /**
     * Reproduce el caso real: pedir una pagina que no existe devolvia una
     * tabla vacia rotulada "Pagina 5000 de 4", y con un numero lo bastante
     * grande el offset se desbordaba a float y tiraba un 500. Ahora la
     * peticion cae en la ultima pagina real, que si trae filas, y el listado
     * informa en que pagina quedo parado para que la vista no mienta.
     *
     * Vale con y sin filtro de estado: en los dos casos listado() pagina en SQL.
     */
    public function testUnaPaginaFueraDeRangoCaeEnLaUltimaQueExiste(): void
    {
        $repo = new BoletaRepository();

        foreach ([null, 'pagada'] as $estado) {
            $primera = $repo->listado('2000-01-01', '2100-01-01', $estado, null, 1);
            if ($primera['total'] === 0) {
                continue;
            }

            $ultima = $repo->listado('2000-01-01', '2100-01-01', $estado, null, (int) '9999999999999999999');

            self::assertSame($primera['totalPaginas'], $ultima['pagina'], 'tiene que quedar parado en la ultima pagina');
            self::assertNotEmpty($ultima['filas'], 'la ultima pagina real siempre trae filas');
            self::assertSame(
                $repo->listado('2000-01-01', '2100-01-01', $estado, null, $primera['totalPaginas'])['filas'],
                $ultima['filas']
            );
        }
    }
}

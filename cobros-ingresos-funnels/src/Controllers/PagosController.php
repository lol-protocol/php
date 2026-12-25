<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Exportaciones\CsvDePagos;
use App\Http\Descarga;
use App\Http\EnvioUnico;
use App\Consulta\FiltroDePeriodo;
use App\Consulta\Filtros;
use App\Vista\Paginacion;
use App\Http\Peticion;
use App\Operaciones\RegistroDePago;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Reportes\IngresosYCobrosRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Repositories\Reportes\DevolucionesEnReportes;
use App\Repositories\Pagos\PagoRepository;
use App\Vista\View;

/** Los pagos: la lista, su CSV y el alta. Editar y anular uno que ya existe estan en CorreccionesDePagoController. */
final class PagosController
{
    public function index(): void
    {
        $filtros = FiltroDePeriodo::rangoActivo();
        ['desde' => $desde, 'hasta' => $hasta] = $filtros;
        $filtros['avisos'] = [...Avisos::confirmaciones('pagos'), ...$filtros['avisos']];
        $cliente = Filtros::texto('cliente');
        $pagina = Paginacion::pagina();

        $ingresosRepo = new IngresosYCobrosRepository();
        $listado = (new PagoRepository())->listado($desde, $hasta, $cliente, $pagina);

        View::render('pagos/listado', $filtros + [
            'cliente' => $cliente,
            'pagina' => $listado['pagina'],
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'cobrosPorMes' => $ingresosRepo->cobrosPorMes($desde, $hasta),
            'porMetodo' => $ingresosRepo->porMetodo($desde, $hasta),
            'devoluciones' => (new DevolucionesEnReportes())->totalEnRangoUsd($desde, $hasta),
            'pagos' => $listado['filas'],
            'totalPagos' => $listado['total'],
            'totalPaginas' => $listado['totalPaginas'],
            'activePage' => 'pagos',
            'titulo' => 'Pagos',
        ]);
    }

    /**
     * Descarga en CSV TODOS los pagos que el listado mostraria con los filtros de la URL (el
     * periodo y el cliente: los mismos que lee index()), no solo la pagina que se ve. Un
     * periodo invalido cae en el de por defecto como en la pantalla, pero sin avisos.
     */
    public function exportar(): void
    {
        ['desde' => $desde, 'hasta' => $hasta] = FiltroDePeriodo::rangoActivo();
        $cliente = Filtros::texto('cliente');

        Descarga::csv(
            CsvDePagos::NOMBRE,
            CsvDePagos::CABECERA,
            CsvDePagos::filas((new PagoRepository())->exportar($desde, $hasta, $cliente))
        );
    }

    public function nuevo(): void
    {
        $clienteRepo = new ClienteRepository();
        $boletaRepo = new BoletaRepository();
        $clienteId = Peticion::id('cliente_id');
        $clienteElegido = $clienteId > 0 ? $clienteRepo->porId($clienteId) : null;

        $error = EnvioUnico::procesar(static function (?string $token) use ($boletaRepo, $clienteElegido, $clienteId): array {
            if ($token === null) {
                return ['error' => EnvioUnico::MENSAJE_SIN_TOKEN];
            }
            $boletaId = Peticion::idOpcional('boleta_id');
            // La moneda del pago es la de su boleta, o la del pais del cliente si es un anticipo: de ella salen los
            // decimales con que se lee el monto. (Se vuelve a leer la boleta bajo candado, en la operacion.)
            $moneda = $boletaId > 0 ? ($boletaRepo->porId($boletaId)['moneda_codigo'] ?? null) : ($clienteElegido['moneda_codigo'] ?? null);
            $monto = Peticion::monto('monto', $moneda !== null ? MonedaRepository::decimales($moneda) : 2);

            return RegistroDePago::registrar(
                $token,
                $clienteElegido,
                $clienteId,
                $boletaId,
                $monto,
                (string) ($_POST['fecha_pago'] ?? ''),
                (string) ($_POST['metodo'] ?? '')
            );
        });

        View::render('pagos/alta', [
            'clientes' => $clienteRepo->paraSelector(),
            'clientesTruncados' => $clienteRepo->superaElLimiteDelSelector(),
            'clienteElegido' => $clienteElegido,
            'boletasCliente' => $clienteElegido ? $boletaRepo->porCliente($clienteId) : [],
            'error' => $error,
            'valores' => $_POST,
            'activePage' => 'pagos',
            'titulo' => 'Nuevo pago',
        ]);
    }
}

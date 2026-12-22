<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Vista\CeldaNumerica;
use App\Exportaciones\CsvDePagos;
use App\Http\Descarga;
use App\Http\EnvioUnico;
use App\Vista\Etiquetas;
use App\Consulta\FiltroDePeriodo;
use App\Consulta\Filtros;
use App\Vista\Paginacion;
use App\Http\Peticion;
use App\Operaciones\RegistroDePago;
use App\Repositories\BoletaRepository;
use App\Repositories\ClienteRepository;
use App\Repositories\IngresosYCobrosRepository;
use App\Repositories\MonedaRepository;
use App\Repositories\NotaCreditoRepository;
use App\Repositories\PagoRepository;
use App\Vista\View;
use Generator;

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
        $listado = (new PagoRepository())->listado($desde, $hasta, $cliente ?: null, $pagina);

        View::render('pagos/listado', $filtros + [
            'cliente' => $cliente,
            'pagina' => $listado['pagina'],
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'cobrosPorMes' => $ingresosRepo->cobrosPorMes($desde, $hasta),
            'porMetodo' => $ingresosRepo->porMetodo($desde, $hasta),
            'devoluciones' => (new NotaCreditoRepository())->totalEnRangoUsd($desde, $hasta),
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
            CsvDePagos::filas((new PagoRepository())->exportar($desde, $hasta, $cliente ?: null))
        );
    }

    public function nuevo(): void
    {
        $clienteRepo = new ClienteRepository();
        $boletaRepo = new BoletaRepository();
        $error = null;
        $clienteId = (int) ($_GET['cliente_id'] ?? $_POST['cliente_id'] ?? 0);
        $clienteElegido = $clienteId > 0 ? $clienteRepo->porId($clienteId) : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = EnvioUnico::tokenRecibido();
            // Mismo formulario enviado otra vez (doble clic): el pago ya se
            // registro. Sin esto se volvia a validar y a crear otro igual.
            EnvioUnico::redirigirSiYaSeUso($token);

            $fechaPago = (string) ($_POST['fecha_pago'] ?? '');
            $metodo = (string) ($_POST['metodo'] ?? '');
            $boletaId = (int) ($_POST['boleta_id'] ?? 0);
            // La moneda del pago es la de su boleta, o la del pais del cliente si es un anticipo: de ella salen los
            // decimales con que se lee el monto. (Se vuelve a leer la boleta bajo candado, mas abajo.)
            $monedaDelPago = $boletaId > 0 ? ($boletaRepo->porId($boletaId)['moneda_codigo'] ?? null) : ($clienteElegido['moneda_codigo'] ?? null);
            $monto = Peticion::monto('monto', $monedaDelPago !== null ? MonedaRepository::decimales($monedaDelPago) : 2);

            if ($token === null) {
                $error = EnvioUnico::MENSAJE_SIN_TOKEN;
            } else {
                $resultado = RegistroDePago::registrar($token, $clienteElegido, $clienteId, $boletaId, $monto, $fechaPago, $metodo);

                if (isset($resultado['redireccion'])) {
                    Peticion::redirigir($resultado['redireccion']);
                }
                $error = $resultado['error'];
            }
        }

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

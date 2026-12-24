<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Exportaciones\CsvDeBoletas;
use App\Http\Descarga;
use App\Http\EnvioUnico;
use App\Vista\Etiquetas;
use App\Consulta\FiltroDePeriodo;
use App\Consulta\Filtros;
use App\Vista\Paginacion;
use App\Http\Peticion;
use App\Operaciones\AltaDeBoleta;
use App\Repositories\Cartera\CarteraAbierta;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Reportes\IngresosYCobrosRepository;
use App\Repositories\Catalogos\MonedaRepository;
use App\Vista\View;

/** Las boletas: la lista, su CSV y el alta. Editar y anular una que ya existe estan en CorreccionesDeBoletaController. */
final class BoletasController
{
    public function index(): void
    {
        $filtros = FiltroDePeriodo::rangoActivo();
        ['desde' => $desde, 'hasta' => $hasta] = $filtros;
        $filtros['avisos'] = [...Avisos::confirmaciones('cobros'), ...$filtros['avisos']];
        $estado = Filtros::opcion('estado', Etiquetas::estadosBoleta(), '');
        if (Filtros::opcionInexistente('estado', Etiquetas::estadosBoleta())) {
            // Antes un estado inventado daba la tabla vacia con el selector en "Todos".
            $filtros['avisos'][] = Avisos::atencion('El estado pedido no existe; se muestran las boletas de todos los estados.');
        }
        $cliente = Filtros::texto('cliente');
        $pagina = Paginacion::pagina();

        $ingresosRepo = new IngresosYCobrosRepository();
        $antiguedad = (new CarteraAbierta())->carteraPorAntiguedad();
        $listado = (new BoletaRepository())->listado($desde, $hasta, $estado ?: null, $cliente ?: null, $pagina);

        View::render('boletas/listado', $filtros + [
            'estado' => $estado,
            'cliente' => $cliente,
            'pagina' => $listado['pagina'],
            'tasas' => MonedaRepository::estadoDeLasTasas(),
            'kpis' => $ingresosRepo->kpis($desde, $hasta),
            'ingresosPorMes' => $ingresosRepo->ingresosPorMes($desde, $hasta),
            'antiguedad' => $antiguedad,
            'carteraPendiente' => array_sum($antiguedad),
            'boletas' => $listado['filas'],
            'totalBoletas' => $listado['total'],
            'totalPaginas' => $listado['totalPaginas'],
            'activePage' => 'cobros',
            'titulo' => 'Cobros e ingresos',
        ]);
    }

    /**
     * Descarga en CSV TODAS las boletas que el listado mostraria con los filtros de la URL
     * (el periodo, el estado y el cliente: los mismos que lee index()), no solo la pagina
     * que se ve. Un filtro invalido cae en su valor por defecto como en la pantalla, pero
     * sin avisos: aca no hay donde mostrarlos.
     */
    public function exportar(): void
    {
        ['desde' => $desde, 'hasta' => $hasta] = FiltroDePeriodo::rangoActivo();
        $estado = Filtros::opcion('estado', Etiquetas::estadosBoleta(), '');
        $cliente = Filtros::texto('cliente');

        Descarga::csv(
            CsvDeBoletas::NOMBRE,
            CsvDeBoletas::CABECERA,
            CsvDeBoletas::filas((new BoletaRepository())->exportar($desde, $hasta, $estado ?: null, $cliente ?: null))
        );
    }

    public function nueva(): void
    {
        $clienteRepo = new ClienteRepository();
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = EnvioUnico::tokenRecibido();
            // Mismo formulario enviado otra vez (doble clic): la boleta ya
            // se creo, se redirige igual que la primera vez.
            EnvioUnico::redirigirSiYaSeUso($token);

            $clienteId = (int) ($_POST['cliente_id'] ?? 0);
            $concepto = trim((string) ($_POST['concepto'] ?? ''));
            $cliente = $clienteId > 0 ? $clienteRepo->porId($clienteId) : null;
            // Los decimales de la moneda de la boleta (la del pais del cliente) deciden como se lee el monto.
            $monto = Peticion::monto('monto', $cliente !== null ? MonedaRepository::decimales($cliente['moneda_codigo']) : 2);
            $fechaEmision = (string) ($_POST['fecha_emision'] ?? '');
            $fechaVencimiento = (string) ($_POST['fecha_vencimiento'] ?? '');

            $resultado = AltaDeBoleta::crear($token, $cliente, $clienteId, $concepto, $monto, $fechaEmision, $fechaVencimiento);
            if (isset($resultado['redireccion'])) {
                Peticion::redirigir($resultado['redireccion']);
            }
            $error = $resultado['error'];
        }

        // El cliente elegido llega por POST (al reenviar con un error) o por ?cliente_id=
        // (el enlace "Nueva boleta" de su ficha); se incluye aunque quede fuera del limite del selector.
        $clienteElegido = (int) ($_POST['cliente_id'] ?? $_GET['cliente_id'] ?? 0);

        View::render('boletas/alta', [
            'clientes' => $clienteRepo->paraSelector($clienteElegido > 0 ? $clienteElegido : null),
            'clientesTruncados' => $clienteRepo->superaElLimiteDelSelector(),
            'error' => $error,
            'valores' => $_POST + ['cliente_id' => $clienteElegido],
            'activePage' => 'cobros',
            'titulo' => 'Nueva boleta',
        ]);
    }
}

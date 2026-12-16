<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Vista\Avisos;
use App\Vista\CeldaNumerica;
use App\Http\Descarga;
use App\Http\EnvioUnico;
use App\Vista\Etiquetas;
use App\Consulta\FiltroDePeriodo;
use App\Consulta\Filtros;
use App\Vista\Paginacion;
use App\Http\Peticion;
use App\Dominio\ReglasDePago;
use App\Operaciones\AnulacionDePago;
use App\Operaciones\EdicionDePago;
use App\Operaciones\RegistroDePago;
use App\Repositories\BoletaRepository;
use App\Repositories\ClienteRepository;
use App\Repositories\IngresosYCobrosRepository;
use App\Repositories\MonedaRepository;
use App\Repositories\NotaCreditoRepository;
use App\Repositories\PagoRepository;
use App\Vista\View;
use Generator;

final class PagosController
{
    /** Por que no se anula un pago cuya boleta ya se anulo: la nota de credito ya devolvio lo cobrado. */
    private const NO_SE_ANULA_UN_PAGO_DE_BOLETA_ANULADA = 'La boleta de este pago está anulada y ya tiene su nota de crédito: anularlo descontaría la plata dos veces.';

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
            'pagos',
            ['ID', 'Fecha', 'Cliente ID', 'Cliente', 'Boleta', 'Método', 'Moneda', 'Monto', 'Anulado'],
            self::filasParaExportar((new PagoRepository())->exportar($desde, $hasta, $cliente ?: null))
        );
    }

    /**
     * Cada pago como una fila de CSV: el monto va como numero (no como texto), con los decimales de su
     * moneda (CeldaNumerica), y la boleta vacia si es un anticipo.
     *
     * @param iterable<array<string, mixed>> $pagos
     * @return Generator<int, list<string|int|float|CeldaNumerica|null>>
     */
    private static function filasParaExportar(iterable $pagos): Generator
    {
        foreach ($pagos as $p) {
            yield [
                (int) $p['id'],
                $p['fecha_pago'],
                (int) $p['cliente_id'],
                $p['cliente'],
                $p['boleta_id'] === null ? null : (int) $p['boleta_id'],
                Etiquetas::metodoPago($p['metodo']),
                $p['moneda_codigo'],
                CeldaNumerica::monto((float) $p['monto'], $p['moneda_codigo']),
                $p['anulada'] ? 'Sí' : 'No',
            ];
        }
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

    public function editar(): void
    {
        $id = Peticion::id();
        $pagoRepo = new PagoRepository();
        $pago = $pagoRepo->porId($id);
        if (Peticion::abortarSiNoExiste($pago, 'Pago no encontrado.')) {
            return;
        }
        if (Peticion::abortarSiConflicto($pago['anulada'], 'El pago está anulado y no se puede editar.')) {
            return;
        }

        $boleta = $pago['boleta_id'] ? (new BoletaRepository())->porId($pago['boleta_id']) : null;
        if (Peticion::abortarSiConflicto(
            ReglasDePago::boletaAnuladaCongelaElPago($boleta),
            'La boleta de este pago está anulada y ya tiene su nota de crédito: editarlo descuadraría la devolución.'
        )) {
            return;
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $monto = Peticion::monto('monto', MonedaRepository::decimales($pago['moneda_codigo']));
            $fechaPago = (string) ($_POST['fecha_pago'] ?? '');
            $metodo = (string) ($_POST['metodo'] ?? '');

            $resultado = EdicionDePago::editar($id, $monto, $fechaPago, $metodo);

            if ($resultado === null) {
                Peticion::redirigir('?page=pagos&editado=' . $id);
            }
            $error = $resultado;
            $pago = array_merge($pago, ['monto' => $monto, 'fecha_pago' => $fechaPago, 'metodo' => $metodo]);
        }

        View::render('pagos/edicion', [
            'pago' => $pago,
            'error' => $error,
            'activePage' => 'pagos',
            'titulo' => 'Editar pago',
        ]);
    }

    public function anular(): void
    {
        $id = Peticion::id();
        $pagoRepo = new PagoRepository();
        $pago = $pagoRepo->porId($id);
        if (Peticion::abortarSiNoExiste($pago, 'Pago no encontrado.')) {
            return;
        }

        $boleta = $pago['boleta_id'] ? (new BoletaRepository())->porId($pago['boleta_id']) : null;
        if (Peticion::abortarSiConflicto(
            ReglasDePago::boletaAnuladaCongelaElPago($boleta),
            self::NO_SE_ANULA_UN_PAGO_DE_BOLETA_ANULADA
        )) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $congelado = AnulacionDePago::anular($id, $pago);
            if (Peticion::abortarSiConflicto($congelado, self::NO_SE_ANULA_UN_PAGO_DE_BOLETA_ANULADA)) {
                return;
            }
            Peticion::redirigir('?page=pagos&anulado=' . $id);
        }

        View::render('pagos/anulacion', [
            'pago' => $pago,
            'activePage' => 'pagos',
            'titulo' => 'Anular pago',
        ]);
    }

}

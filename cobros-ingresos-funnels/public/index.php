<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Controllers\AuditoriaController;
use App\Controllers\ClientesController;
use App\Controllers\CorreccionesDeBoletaController;
use App\Controllers\CorreccionesDeClienteController;
use App\Controllers\CorreccionesDePagoController;
use App\Controllers\BoletasController;
use App\Controllers\CobranzaController;
use App\Controllers\CohortesController;
use App\Controllers\DashboardController;
use App\Controllers\FlujoDeCajaController;
use App\Controllers\FunnelController;
use App\Controllers\HistorialDeTasasController;
use App\Controllers\NotasCreditoController;
use App\Controllers\PagosController;
use App\Nucleo\Database;
use App\Nucleo\ManejadorDeErrores;
use App\Http\Peticion;
use App\Http\Router;
use App\Http\CabecerasDeSeguridad;

ini_set('display_errors', '0');
ManejadorDeErrores::registrar();
Peticion::normalizarParametros();

foreach (CabecerasDeSeguridad::listado() as $nombre => $valor) {
    header("{$nombre}: {$valor}");
}

try {
    Database::connection();
} catch (Throwable $e) {
    // El detalle (que variable falta, o por que fallo la conexion) va al log
    // y no a la respuesta: puede nombrar el host o el usuario de la base.
    error_log('No se pudo conectar a la base de datos: ' . $e->getMessage());
    http_response_code(500);
    echo 'No se pudo conectar a la base de datos. Revisá la configuración (variables DB_*, ver README) y el log de errores de PHP.';
    exit;
}

$router = new Router();

// Sin login: todas las paginas son publicas (ver _Garbage/README.md).
$paginas = [
    'dashboard' => fn () => (new DashboardController())->index(),
    'cobros' => fn () => (new BoletasController())->index(),
    'cobros-csv' => fn () => (new BoletasController())->exportar(),
    'boleta-nueva' => fn () => (new BoletasController())->nueva(),
    'boleta-editar' => fn () => (new CorreccionesDeBoletaController())->editar(),
    'boleta-anular' => fn () => (new CorreccionesDeBoletaController())->anular(),
    'cobranza' => fn () => (new CobranzaController())->index(),
    'cobranza-csv' => fn () => (new CobranzaController())->exportar(),
    'flujo' => fn () => (new FlujoDeCajaController())->index(),
    'flujo-csv' => fn () => (new FlujoDeCajaController())->exportar(),
    'pagos' => fn () => (new PagosController())->index(),
    'pagos-csv' => fn () => (new PagosController())->exportar(),
    'pago-nuevo' => fn () => (new PagosController())->nuevo(),
    'pago-editar' => fn () => (new CorreccionesDePagoController())->editar(),
    'pago-anular' => fn () => (new CorreccionesDePagoController())->anular(),
    'notas' => fn () => (new NotasCreditoController())->index(),
    'notas-csv' => fn () => (new NotasCreditoController())->exportar(),
    'nota-devolver' => fn () => (new NotasCreditoController())->devolver(),
    'funnel' => fn () => (new FunnelController())->index(),
    'funnel-csv' => fn () => (new FunnelController())->exportar(),
    'cohortes' => fn () => (new CohortesController())->index(),
    'cohortes-csv' => fn () => (new CohortesController())->exportar(),
    'clientes' => fn () => (new ClientesController())->index(),
    'cliente-nuevo' => fn () => (new ClientesController())->nuevo(),
    'cliente' => fn () => (new ClientesController())->ficha(),
    'cliente-rango' => fn () => (new CorreccionesDeClienteController())->corregirRango(),
    'cliente-anonimizar' => fn () => (new CorreccionesDeClienteController())->anonimizar(),
    'cliente-deshacer-anonimizacion' => fn () => (new CorreccionesDeClienteController())->deshacerAnonimizacion(),
    'tasas' => fn () => (new HistorialDeTasasController())->index(),
    'tasas-csv' => fn () => (new HistorialDeTasasController())->exportar(),
    'auditoria' => fn () => (new AuditoriaController())->index(),
];
foreach ($paginas as $pagina => $manejador) {
    $router->add($pagina, $manejador);
}

$page = $_GET['page'] ?? 'dashboard';
$router->dispatch($page);

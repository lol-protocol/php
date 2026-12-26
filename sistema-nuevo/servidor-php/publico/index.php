<?php

declare(strict_types=1);

use SistemaNuevo\Api\InterruptoresApi;
use SistemaNuevo\Api\Peticion;
use SistemaNuevo\Api\Rutas;
use SistemaNuevo\Api\Respuestas;
use SistemaNuevo\Auth\Sesion;

require_once __DIR__ . '/../codigo/cargador.php';
// La interfaz (interfaz/) corre en otro puerto que esta API, así que la cookie de
// sesión viaja entre orígenes: hay que reflejar un origen conocido puntual (nunca
// "*") y habilitar credenciales explícitamente, o el navegador descarta la cookie.
// Configurable por variable de entorno (mismo patrón que ConexionBd.php), con
// default de desarrollo local para que el sistema funcione sin configurar nada.
$origenesPermitidos = [getenv('BACKOFFICE_CORS_ORIGEN') ?: 'http://localhost:8082'];
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origen, $origenesPermitidos, true)) {
    header('Access-Control-Allow-Origin: ' . $origen);
    header('Access-Control-Allow-Credentials: true');
}

// El login manda Content-Type: application/json, así que el navegador antepone
// un preflight OPTIONS: hay que responderlo (con los mismos headers CORS de
// arriba) antes de que llegue ninguna cookie de sesión real.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, POST, DELETE');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    http_response_code(204);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

Sesion::iniciar();

// parse_url() devuelve false con una dirección mal formada («///»): se atiende como la raíz, en vez de romper con un TypeError.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';
$ruta = Rutas::resolver($path);

// Libera el lock del archivo de sesión ni bien terminamos de leerla (auth +
// CSRF ya solo necesitan lectura de acá en más): si no, cualquier pedido
// concurrente de la misma pestaña -- aunque sea a otro endpoint -- se
// serializa esperando este mismo lock, sin importar cuántos workers tenga
// el server. Las rutas que manejan la sesión por su cuenta (login, logout,
// session; ver Api/Rutas.php) son la excepción: necesitan la sesión abierta para
// escribir en ella.
if ($ruta === null || !$ruta['sesion']) {
    session_write_close();
}

try {
    if ($ruta === null) {
        Respuestas::noEncontrado();
    } elseif (!$ruta['sesion'] && !Sesion::estaAutenticado()) {
        Respuestas::noAutenticado();
    } elseif ($ruta['lectura'] && !Peticion::exigirLectura()) {
        // Peticion::exigirLectura() ya respondió 405: la ruta solo se lee.
    } elseif (!$ruta['sesion'] && !InterruptoresApi::exigir($ruta['handler'])) {
        // InterruptoresApi::exigir() ya respondió: la función de esta ruta está apagada (ver InterruptoresApi).
    } else {
        ($ruta['handler'])(...$ruta['args']);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    Respuestas::error(500, 'error_interno', 'error interno del servidor');
}

<?php

declare(strict_types=1);

use App\Support\Nucleo\Config;
use App\Support\Nucleo\Container;
use App\Support\Datos\Database;
use App\Support\Web\ErrorPage;
use App\Support\Operacion\HealthCheck;
use App\Support\Web\HostParser;
use App\Support\Datos\Migrator;
use App\Support\Rutas\Router;
use App\Support\Web\UrlHelper;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Seguridad\SessionManager;
use App\Support\Seguridad\HttpSecurityHeaders;
use App\Support\Seguridad\RateLimiter;
use App\Support\Rutas\RegistroDeRespuesta;

/**
 * Main Application Entry Point
 * Loads the route registry for the current domain and dispatches the request.
 */

// PHP's built-in server (development and the tests) hands EVERY request to this script when it is the router,
// files included; a real web server (nginx, Apache) serves an existing file itself and never gets here. So that
// /b.js works in both, let the built-in server serve a file that exists under public/ (never a dotfile or a .php).
if (PHP_SAPI === 'cli-server') {
    $estatico = realpath(__DIR__ . '/' . ltrim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'));
    if ($estatico !== false && is_file($estatico) && str_starts_with($estatico, __DIR__ . DIRECTORY_SEPARATOR)
        && !str_ends_with($estatico, '.php') && !str_starts_with(basename($estatico), '.')) {
        return false;
    }
}

define('APP_ROOT', dirname(__DIR__));

require APP_ROOT . '/vendor/autoload.php';
require APP_ROOT . '/src/ayudas-de-vista.php';

Config::load();

define('APP_BASE_PATH', '/');
define('DEBUG_MODE', getenv('DEBUG') === 'true');

HealthCheck::handle();

SessionManager::getInstance()->resume();
HttpSecurityHeaders::enviarCabeceras();

$container = Container::getInstance();

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$site = HostParser::sitio($host);
$locale = HostParser::idiomaDe($host);

$container->singleton('router', function ($c) use ($site) {
    $router = new Router();
    $router->cargarConfig(APP_ROOT . "/config/routes/{$site}.php");
    return $router;
});

// Each site has its own database; see docs/DATABASE.md for which engine
// fits which site. The connection opens lazily on the first query.
$container->singleton('db', fn() => Database::delSitio($site));

$container->singleton('url', function ($c) {
    return new UrlHelper($c->get('router'));
});

ServiceLocator::initialize($container, $locale);
$locator = ServiceLocator::getInstance();

if (!RateLimiter::getInstance()->permiteElPedido(100, 60)) {
    echo ErrorPage::cuerpo(429, 'Demasiadas solicitudes');
    exit;
}

// After the limiter, because this one does reach the database.
HealthCheck::handleReady($container->get('db'), Migrator::delSitio($container->get('db'), $site), $locator->registro());

$response = $locator->enrutador()->despachar();
RegistroDeRespuesta::registrar($locator->enrutador());
echo $response;

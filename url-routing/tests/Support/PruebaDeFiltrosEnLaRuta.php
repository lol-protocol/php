<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Routing\ByLengthMatchStrategy;
use App\Support\Rutas\Router;
use App\Support\Web\UrlHelper;
use PHPUnit\Framework\TestCase;

/**
 * Lo común de las pruebas de FiltrosEnLaRuta: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeFiltrosEnLaRuta extends TestCase
{
    protected ByLengthMatchStrategy $estrategia;
    /** @var array<string, mixed> */
    protected array $config;

    protected function setUp(): void
    {
        $this->estrategia = new ByLengthMatchStrategy();
        $this->config = require __DIR__ . '/../../config/routes/pos.php';
    }

    protected function ayudante(): UrlHelper
    {
        $_SERVER['REQUEST_URI'] = '/';
        $router = new Router();
        $router->cargarConfig(__DIR__ . '/../../config/routes/pos.php');

        return new UrlHelper($router);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_URI']);
    }
}

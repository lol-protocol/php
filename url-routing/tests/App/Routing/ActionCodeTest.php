<?php

declare(strict_types=1);

namespace Tests\App\Routing;

use App\Support\Rutas\Router;
use PHPUnit\Framework\TestCase;

/**
 * Router::codigoDeAccion(): the digit after the id that a type's action has in the routes config, so a controller
 * that builds the URL of one of its own pages doesn't repeat the number.
 */
class ActionCodeTest extends TestCase
{
    private function router(string $sitio): Router
    {
        $router = new Router();
        $router->cargarConfig(__DIR__ . "/../../../config/routes/{$sitio}.php");

        return $router;
    }

    public function testDevuelveElCodigoQueDiceLaConfiguracion(): void
    {
        $router = $this->router('genealogy');

        $config = require __DIR__ . '/../../../config/routes/genealogy.php';
        foreach ($config['by_length'] as $entrada) {
            foreach ($entrada['actions'] as $codigo => $metodo) {
                $this->assertSame($codigo, $router->codigoDeAccion($entrada['type'], $metodo), "{$entrada['type']} {$metodo}");
            }
        }
    }

    public function testLasPestanasDeUnaPersonaTienenSusCodigos(): void
    {
        $router = $this->router('genealogy');

        $this->assertSame(
            ['ascendencia' => 1, 'descendencia' => 2, 'vinculos' => 3, 'cronologia' => 4, 'viva' => 5],
            array_combine(
                ['ascendencia', 'descendencia', 'vinculos', 'cronologia', 'viva'],
                array_map(fn(string $accion): ?int => $router->codigoDeAccion('persona', $accion), ['ascendencia', 'descendencia', 'vinculos', 'cronologia', 'viva'])
            ),
            'the personas\' URLs that already circulate (/{id}/1/ ... /{id}/5/) must keep their meaning'
        );
    }

    public function testNullSiElTipoOLaAccionNoExisten(): void
    {
        $router = $this->router('genealogy');

        $this->assertNull($router->codigoDeAccion('persona', 'no_existe'));
        $this->assertNull($router->codigoDeAccion('no_existe', 'ascendencia'));
        $this->assertNull($router->codigoDeAccion('suceso', 'ascendencia'), 'a type with no actions');
        $this->assertNull($this->router('pos')->codigoDeAccion('persona', 'ascendencia'), 'the other site has no personas');
    }

    public function testTheDigitsOfAnIdSayItsType(): void
    {
        $router = $this->router('genealogy');

        $this->assertSame('persona', $router->tipoDeId('6128473101'));
        $this->assertSame('grupo', $router->tipoDeId('582317'));
        foreach (['', 'abcdefghij', '612847310a', '-128473101', ' 128473101', '123456789012'] as $noEsUnId) {
            $this->assertNull($router->tipoDeId($noEsUnId), var_export($noEsUnId, true));
        }
    }
}

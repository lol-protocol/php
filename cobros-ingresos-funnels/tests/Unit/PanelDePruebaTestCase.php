<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Tests\Apoyo\ServidorPhp;
use PHPUnit\Framework\TestCase;

/**
 * Un php -S local que hace de panel protegido, abierto, a medias o con redirección, y la carpeta temporal de su router; lo comparten las pruebas por HTTP y las del comando.
 */
abstract class PanelDePruebaTestCase extends TestCase
{
    private static ?ServidorPhp $servidor = null;

    protected static string $base = '';

    public static function setUpBeforeClass(): void
    {
        // El primer tramo de la ruta elige como se porta el "panel": /cerrado, /abierto, /mixto, /redirige, /roto.
        self::$servidor = ServidorPhp::conRouter(<<<'PHP'
            <?php
            $partes = explode('/', trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/'));
            $pantalla = $_GET['page'] ?? '';
            $pedirCredenciales = static function (): void {
                http_response_code(401);
                header('WWW-Authenticate: Basic realm="Panel"');
            };
            switch ($partes[0]) {
                case 'cerrado':
                    $pedirCredenciales();
                    break;
                case 'cerrado-con-403':
                    http_response_code(403);
                    break;
                case 'abierto':
                    echo 'el panel';
                    break;
                case 'mixto':   // protegida la raiz, abierta una pantalla
                    $pantalla === 'clientes' ? print('los clientes') : $pedirCredenciales();
                    break;
                case 'redirige':
                    http_response_code(301);
                    header('Location: https://panel.ejemplo.com/');
                    break;
                case 'roto':
                    http_response_code(502);
                    break;
                default:
                    http_response_code(404);
            }
            PHP);
        self::$base = self::$servidor->base;
    }

    public static function tearDownAfterClass(): void
    {
        self::$servidor?->detener();
        self::$servidor = null;
    }
}

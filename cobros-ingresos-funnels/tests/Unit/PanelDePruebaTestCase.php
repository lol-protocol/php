<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Un php -S local que hace de panel protegido, abierto, a medias o con redirección, y la carpeta temporal de su router; lo comparten las pruebas por HTTP y las del comando.
 */
abstract class PanelDePruebaTestCase extends TestCase
{
    /** @var resource|null */
    protected static $servidor = null;

    protected static string $base = '';

    protected static string $carpeta = '';

    public static function setUpBeforeClass(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            throw new RuntimeException('No se pudo reservar un puerto para el servidor de prueba.');
        }
        $puerto = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        self::$carpeta = sys_get_temp_dir() . '/acceso-' . bin2hex(random_bytes(4));
        mkdir(self::$carpeta);
        // El primer tramo de la ruta elige como se porta el "panel": /cerrado, /abierto, /mixto, /redirige, /roto.
        file_put_contents(self::$carpeta . '/router.php', <<<'PHP'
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

        $servidor = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:{$puerto}", self::$carpeta . '/router.php'],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $tuberias
        );
        if ($servidor === false) {
            throw new RuntimeException('No se pudo lanzar php -S.');
        }
        self::$servidor = $servidor;
        self::$base = "http://127.0.0.1:{$puerto}";

        for ($intento = 0; $intento < 100; $intento++) {
            $conexion = @fsockopen('127.0.0.1', $puerto);
            if ($conexion !== false) {
                fclose($conexion);
                return;
            }
            usleep(50_000);
        }
        throw new RuntimeException('El servidor de prueba no arranco.');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$servidor)) {
            proc_terminate(self::$servidor);
            proc_close(self::$servidor);
        }
        self::$servidor = null;
        @unlink(self::$carpeta . '/router.php');
        @rmdir(self::$carpeta);
    }
}

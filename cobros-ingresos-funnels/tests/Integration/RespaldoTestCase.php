<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Config;
use App\Respaldo\RespaldoDeLaBase;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Lo que comparten las pruebas del respaldo: una carpeta temporal por prueba, la conexión de los tests y los ayudantes para dejar y listar archivos.
 */
abstract class RespaldoTestCase extends TestCase
{
    protected string $carpeta = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = sys_get_temp_dir() . '/respaldos-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->carpeta)) {
            foreach (scandir($this->carpeta) ?: [] as $nombre) {
                if ($nombre !== '.' && $nombre !== '..') {
                    @unlink($this->carpeta . '/' . $nombre);
                }
            }
            @rmdir($this->carpeta);
        }
        parent::tearDown();
    }

    /** @return array{host: string, port: string, nombre: string, usuario: string, clave: string} */
    protected static function conexion(): array
    {
        ['DB_NAME' => $nombre, 'DB_USER' => $usuario, 'DB_PASSWORD' => $clave] = Config::variablesObligatorias([
            'DB_NAME' => 'cobros_ingresos_funnels',
            'DB_USER' => 'cobros_app',
            'DB_PASSWORD' => 'cobros_app_dev',
        ]);

        return ['host' => Config::variable('DB_HOST', '127.0.0.1'), 'port' => Config::variable('DB_PORT', '5432'), 'nombre' => $nombre, 'usuario' => $usuario, 'clave' => $clave];
    }

    /** @param array{host: string, port: string, nombre: string, usuario: string, clave: string}|null $conexion */
    protected function respaldo(int $dias = 14, string $pgDump = 'pg_dump', ?array $conexion = null): RespaldoDeLaBase
    {
        return new RespaldoDeLaBase($conexion ?? self::conexion(), $this->carpeta, $dias, $pgDump);
    }

    protected function nombre(string $base, string $momento): string
    {
        return RespaldoDeLaBase::nombreDelArchivo($base, new DateTimeImmutable($momento, new DateTimeZone('UTC')));
    }

    /** Un archivo que ya estaba en la carpeta (de un respaldo anterior o ajeno). */
    protected function dejar(string $nombre, string $contenido = 'x'): string
    {
        if (!is_dir($this->carpeta)) {
            mkdir($this->carpeta, 0700, true);
        }
        $ruta = $this->carpeta . '/' . $nombre;
        file_put_contents($ruta, $contenido);

        return $ruta;
    }

    /** @return list<string> */
    protected function archivos(): array
    {
        return array_values(array_diff(scandir($this->carpeta) ?: [], ['.', '..']));
    }
}

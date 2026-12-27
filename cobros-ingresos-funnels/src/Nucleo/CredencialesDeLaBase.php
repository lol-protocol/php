<?php

declare(strict_types=1);

namespace App\Nucleo;

use RuntimeException;

/**
 * Con que base se conecta la app. Es el unico lugar que sabe las DB_* y sus valores de desarrollo: Database la usa para conectarse
 * y RespaldoDeLaBase para el pg_dump, asi que no pueden desviarse.
 */
final class CredencialesDeLaBase
{
    private const MODOS_SSL = ['disable', 'allow', 'prefer', 'require', 'verify-ca', 'verify-full'];

    /**
     * Host y puerto (con un valor estandar que sirve en cualquier entorno) y nombre, usuario y clave (obligatorios fuera de
     * desarrollo; ver Config::variablesObligatorias()).
     *
     * @return array{host: string, port: string, nombre: string, usuario: string, clave: string, sslmode?: string}
     */
    public static function leer(): array
    {
        ['DB_NAME' => $nombre, 'DB_USER' => $usuario, 'DB_PASSWORD' => $clave] = Config::variablesObligatorias([
            'DB_NAME' => 'cobros_ingresos_funnels',
            'DB_USER' => 'cobros_app',
            'DB_PASSWORD' => 'cobros_app_dev',
        ]);

        $base = [
            'host' => Config::variable('DB_HOST', '127.0.0.1'),
            'port' => Config::variable('DB_PORT', '5432'),
            'nombre' => $nombre,
            'usuario' => $usuario,
            'clave' => $clave,
        ];

        // Sin definir, no se manda nada: libpq sigue mirando PGSSLMODE. Lista cerrada porque va dentro del DSN.
        $sslmode = Config::variable('DB_SSLMODE', '');
        if ($sslmode === '') {
            return $base;
        }
        if (!in_array($sslmode, self::MODOS_SSL, true)) {
            throw new RuntimeException('DB_SSLMODE (o el sslmode de DATABASE_URL) debe ser disable, allow, prefer, require, verify-ca o verify-full.');
        }

        return $base + ['sslmode' => $sslmode];
    }
}

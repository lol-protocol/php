<?php

declare(strict_types=1);

namespace App\Nucleo;

use RuntimeException;

/** La DATABASE_URL de PostgreSQL desarmada en las DB_* que usa la app. */
final class UrlDeLaBase
{
    private const VARIABLES = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_SSLMODE'];

    /** El dato que trae la DATABASE_URL del entorno o, si no esta, la del .env; null si no hay URL o $nombre no es una de las DB_*. */
    public static function variable(string $nombre): ?string
    {
        if (!in_array($nombre, self::VARIABLES, true)) {
            return null;
        }
        $url = getenv('DATABASE_URL');
        $url = $url !== false && $url !== '' ? $url : ArchivoDeEntorno::valor('DATABASE_URL');

        return $url === null ? null : self::componente($url, $nombre);
    }

    /**
     * El valor de DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD o DB_SSLMODE que sale de $url (postgresql://usuario:clave@host:puerto/base?sslmode=require), que es como vps-setup
     * entrega la base; null para cualquier otro nombre o si la URL no trae ese dato. Una URL mal armada es un error que NO repite la URL: lleva la clave.
     */
    public static function componente(string $url, string $nombre): ?string
    {
        if (!in_array($nombre, self::VARIABLES, true)) {
            return null;
        }
        $partes = parse_url($url);
        if (
            $partes === false
            || !in_array($partes['scheme'] ?? '', ['postgres', 'postgresql'], true)
            || ($partes['host'] ?? '') === ''
            || ($partes['user'] ?? '') === ''
            || trim($partes['path'] ?? '', '/') === ''
        ) {
            throw new RuntimeException(
                'DATABASE_URL no es una dirección de PostgreSQL válida (postgresql://usuario:clave@host:puerto/base). '
                . 'No se muestra su valor porque lleva la clave.'
            );
        }

        parse_str($partes['query'] ?? '', $parametros);

        return match ($nombre) {
            'DB_SSLMODE' => is_string($parametros['sslmode'] ?? null) ? $parametros['sslmode'] : null,
            // Una IPv6 va entre corchetes y la ruta de un socket, codificada: PDO quiere las dos sin eso.
            'DB_HOST' => rawurldecode(trim($partes['host'], '[]')),
            'DB_PORT' => isset($partes['port']) ? (string) $partes['port'] : null,
            'DB_NAME' => rawurldecode(trim($partes['path'], '/')),
            'DB_USER' => rawurldecode($partes['user']),
            default => isset($partes['pass']) ? rawurldecode($partes['pass']) : null,
        };
    }
}

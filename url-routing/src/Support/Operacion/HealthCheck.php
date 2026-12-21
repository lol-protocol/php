<?php

declare(strict_types=1);

namespace App\Support\Operacion;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use App\Support\Nucleo\Logger;
use App\Support\Operacion\Salud\Listo;

/**
 * Two probes, for two different questions.
 *
 *  - /health: is PHP answering? It runs before anything else and never touches the database, so it stays
 *    "ok" while the database is down (which is what a liveness probe wants).
 *  - /ready: can this site serve? It asks the site's database (the Host picks which) and whether every
 *    migration has been applied, which is what catches a deploy that forgot `bin/migrate.php`. It answers
 *    503 with a body that says which of the two is wrong and nothing more; the detail goes to the log.
 */
class HealthCheck
{
    use Listo;

    public static function isHealthCheckRequest(string $uri): bool
    {
        return self::path($uri) === 'health';
    }

    public static function handle(): void
    {
        if (!self::isHealthCheckRequest($_SERVER['REQUEST_URI'] ?? '/')) {
            return;
        }

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'ok',
            'timestamp' => time(),
        ]);
        exit;
    }

    private static function path(string $uri): string
    {
        return trim((string)strtok($uri, '?'), '/');
    }
}

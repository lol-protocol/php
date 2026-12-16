<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @var array<string, callable> */
    private array $routes = [];

    public function add(string $page, callable $handler): void
    {
        $this->routes[$page] = $handler;
    }

    public function dispatch(string $page): void
    {
        $handler = $this->routes[$page] ?? null;
        if ($handler === null) {
            http_response_code(404);
            echo '404 - página no encontrada';
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::valido()) {
            http_response_code(403);
            echo 'Token de seguridad inválido o expirado. Volvé atrás y probá de nuevo.';
            return;
        }
        $handler();
    }
}

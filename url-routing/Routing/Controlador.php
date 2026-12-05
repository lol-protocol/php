<?php

declare(strict_types=1);

namespace App\Routing;

use App\Support\Retiros;
use App\Support\ResumenDeError;

/** Calls the controller a route resolved to, and turns whatever goes wrong into the response of the error callback. */
final class Controlador
{
    /**
     * @param array{controller: string, method: string, params: array<string, mixed>} $match
     * @param array<string, mixed> $config
     * @param callable(string): string $error what to answer, given the detail, when something fails
     */
    public static function llamar(array $match, array $config, callable $error): string
    {
        $fullClass = 'App\\Controllers\\' . $match['controller'];

        if (!class_exists($fullClass)) {
            return $error("Controller not found: $fullClass");
        }

        try {
            // A page withdrawn after a pedido de retiro, with all its actions: see Retiros.
            if (($config['retiros'] ?? false) && isset($match['params']['id'])) {
                $id = (string)$match['params']['id'];
                $retirada = Retiros::bloqueo(Tipos::paraLargo($config, strlen($id)), (int)$id);
                if ($retirada !== null) {
                    return $retirada;
                }
            }

            $controller = new $fullClass();
            $method = $match['method'];

            if (!method_exists($controller, $method)) {
                return $error("Method not found: {$method}");
            }

            return (string)call_user_func([$controller, $method], $match['params']);
        } catch (\Throwable $e) {
            return $error("Controller error in {$fullClass}::{$match['method']}: " . ResumenDeError::de($e));
        }
    }
}

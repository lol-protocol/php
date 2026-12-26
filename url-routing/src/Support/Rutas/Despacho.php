<?php

declare(strict_types=1);

namespace App\Support\Rutas;

use App\Routing\{Controlador, Redireccion, Resolucion, Respuestas, Tipos};

/**
 * What the Router does with a request once its config is loaded: redirect to the canonical URL, resolve, check the
 * id, call the controller, and answer a 404 or an error. The methods other than despachar() are protected so a test
 * can replace them.
 *
 * Part of App\Support\Rutas\Router (its $config, $segments and $strategies, and `noindex()` of Tablas): it only holds the methods.
 */
trait Despacho
{
    public function despachar(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $destino = Redireccion::destino($this->config, $this->segments, $_SERVER['REQUEST_METHOD'] ?? 'GET', $uri);
        if ($destino !== null) {
            http_response_code(301);
            header("Location: {$destino}");
            return '';
        }

        $match = $this->resolve();
        if (!$match) {
            return $this->responderNoEncontrada();
        }
        if ($this->noindex()) {
            header('X-Robots-Tag: noindex');
        }

        // An id whose check digit does not add up was mistyped or invented: a 404 that needs no query.
        if (isset($match['params']['id'])
            && array_filter([(string)$match['params']['id'], ...array_map('strval', $match['params']['filtros'] ?? [])], fn(string $id): bool => Tipos::digitoNoCoincide($this->config, $id)) !== []) {
            return $this->responderNoEncontrada();
        }

        return $this->llamarControlador($match);
    }

    /**
     * @return array{controller: string, method: string, params: array<string, mixed>}|null
     */
    protected function resolve(): array|null
    {
        return Resolucion::de($this->segments, $this->config, $this->strategies);
    }

    /**
     * @param array{controller: string, method: string, params: array<string, mixed>} $match
     */
    protected function llamarControlador(array $match): string
    {
        return Controlador::llamar($match, $this->config, fn(string $detalle): string => $this->responderError($detalle));
    }

    protected function responderNoEncontrada(): string
    {
        return Respuestas::noEncontrada($this->segments, $this->config);
    }

    protected function responderError(string $detail): string
    {
        return Respuestas::error($detail);
    }
}

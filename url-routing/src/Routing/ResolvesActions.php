<?php

declare(strict_types=1);

namespace App\Routing;

trait ResolvesActions
{
    /**
     * Maps an optional numeric action segment to a controller method name.
     * No segment -> $default; a segment that isn't a configured action -> null
     * (a 404, never a silent fall-back to $default). «01» is not the action 1: the page would have two addresses.
     *
     * @param array<int, string> $actions
     */
    private function resolveAction(array $actions, string|null $code, string $default): string|null
    {
        if ($code === null) {
            return $default;
        }

        if (preg_match('/^(?:0|[1-9]\d*)$/', $code) !== 1) {
            return null;
        }

        return $actions[(int) $code] ?? null;
    }

    /**
     * The match of a route entry: its controller, the method that $code selects (see resolveAction()) and $params.
     * Null when $code names an action the entry does not have.
     *
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $params
     * @return array{controller: string, method: string, params: array<string, mixed>}|null
     */
    private function acierto(array $entry, string|null $code, string $default, array $params): array|null
    {
        $method = $this->resolveAction($entry['actions'] ?? [], $code, $default);

        return $method === null ? null : ['controller' => $entry['controller'], 'method' => $method, 'params' => $params];
    }
}

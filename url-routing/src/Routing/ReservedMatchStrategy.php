<?php

declare(strict_types=1);

namespace App\Routing;

/**
 * An exact first segment ('0', and the 1-letter functions). Normally it takes
 * at most one numeric action; an entry with `ruta` => N instead hands up to N
 * more segments to its controller as params['ruta'], to validate itself.
 */
class ReservedMatchStrategy implements MatchStrategy
{
    use ResolvesActions;

    /**
     * @param list<string> $segments
     * @param array<string, mixed> $config
     */
    public function matches(array $segments, array $config): bool
    {
        return !empty($segments) && isset($config['reserved'][$segments[0]]);
    }

    /**
     * @param list<string> $segments
     * @param array<string, mixed> $config
     * @return array{controller: string, method: string, params: array<string, mixed>}|null
     */
    public function resolve(array $segments, array $config): ?array
    {
        $first = $segments[0];
        $entry = $config['reserved'][$first];

        if (isset($entry['ruta'])) {
            $resto = array_slice($segments, 1);
            return count($resto) > $entry['ruta'] ? null : [
                'controller' => $entry['controller'],
                'method' => $entry['method'],
                'params' => ['ruta' => $resto],
            ];
        }

        if (count($segments) > 2) {
            return null;
        }

        return $this->acierto($entry, $segments[1] ?? null, $entry['method'] ?? 'index', []);
    }
}

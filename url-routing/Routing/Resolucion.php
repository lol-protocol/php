<?php

declare(strict_types=1);

namespace App\Routing;

/** Which route a request's segments select: the first strategy that matches and resolves wins. */
final class Resolucion
{
    /**
     * @param list<string> $segments
     * @param array<string, mixed> $config
     * @param list<MatchStrategy> $strategies
     * @return array{controller: string, method: string, params: array<string, mixed>}|null
     */
    public static function de(array $segments, array $config, array $strategies): array|null
    {
        if (empty($segments)) {
            /** @var array{controller: string, method: string}|null $entry la ruta de la portada, en la configuración */
            $entry = $config['reserved'][''] ?? null;

            return $entry ? $entry + ['params' => []] : null;
        }

        foreach ($strategies as $strategy) {
            if ($strategy->matches($segments, $config)) {
                $match = $strategy->resolve($segments, $config);
                if ($match !== null) {
                    return $match;
                }
            }
        }

        return null;
    }
}

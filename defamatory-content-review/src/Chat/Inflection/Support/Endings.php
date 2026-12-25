<?php

namespace DefamatoryContentReview\Chat\Inflection\Support;

/** Lo que repite la flexión por terminaciones: la misma raíz con cada una de ellas («idiot» + «y», «ę» → «idioty», «idiotę»). */
final class Endings
{
    /**
     * @param list<string> $endings
     * @return list<string> en el orden de las terminaciones, sin quitar repetidas
     */
    public static function on(string $stem, array $endings): array
    {
        return array_map(static fn(string $ending): string => $stem . $ending, $endings);
    }
}

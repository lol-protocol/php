<?php

declare(strict_types=1);

namespace App\Routing;

/** The ways a first segment can select a route, in the order they are tried. */
final class Estrategias
{
    /** @return list<MatchStrategy> */
    public static function todas(): array
    {
        return [
            new ArchivoMatchStrategy(),   // File names (/robots.txt): before the others, a dot fits no other shape
            new ByLengthMatchStrategy(),  // Most common (numeric IDs: /1234/)
            new PlaceMatchStrategy(),     // Common (places: /mx/jalisco/)
            new ReservedMatchStrategy(),  // System paths (/0/, /c/)
        ];
    }
}

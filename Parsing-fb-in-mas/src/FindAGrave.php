<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Memorial de Find a Grave. Lee los microdatos de schema.org: ver «Fuentes de personas fallecidas» en el README. */
final class FindAGrave extends Analizador
{
    public function red(): string
    {
        return 'findagrave';
    }

    public function dominios(): array
    {
        return ['findagrave.com'];
    }

    protected function extraer(array $d, ?string $url): array
    {
        // /memorial/12345/ana-ejemplo → «12345», el número del memorial
        return self::personaConIdDeRuta($d, $url, '#/memorial/(\d+)#i', '\(.*|[-|–].*');
    }
}

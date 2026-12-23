<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Perfil colaborativo de WikiTree. Lee los microdatos de schema.org: ver «Fuentes de personas fallecidas» en el README. */
final class WikiTree extends Analizador
{
    public function red(): string
    {
        return 'wikitree';
    }

    public function dominios(): array
    {
        return ['wikitree.com'];
    }

    protected function extraer(array $d, ?string $url): array
    {
        // /wiki/Ejemplo-12 → «Ejemplo-12», el identificador del perfil en WikiTree
        return self::personaConIdDeRuta($d, $url, '#/wiki/([^/?\#]+)#i', '\(.*|\|.*');
    }
}

<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class Bluesky extends Analizador
{
    public function red(): string
    {
        return 'bluesky';
    }

    public function dominios(): array
    {
        return ['bsky.app'];
    }

    protected function patronesDePublicacion(): array
    {
        return ['/post/'];
    }

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (@ana.bsky.social)»; la dirección es bsky.app/profile/ana.bsky.social
        $deLaRuta = $url !== null && preg_match('#/profile/([^/?\#]+)#', $url, $m) === 1 ? rawurldecode($m[1]) : null;

        return self::perfilDeTitulo(self::titulo($d), self::descripcion($d), $deLaRuta, '[\w.-]+');
    }
}

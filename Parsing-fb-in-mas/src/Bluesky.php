<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class Bluesky extends Analizador
{
    public const string RED = 'bluesky';
    public const array DOMINIOS = ['bsky.app'];
    protected const array PUBLICACIONES = ['/post/'];

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (@ana.bsky.social)»; la dirección es bsky.app/profile/ana.bsky.social
        return self::perfilDeTitulo(self::titulo($d), self::descripcion($d), self::deLaDireccion($url, '#/profile/([^/?\#]+)#'), '[\w.-]+');
    }
}

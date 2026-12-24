<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Twitter, hoy X: el mismo servicio con dos dominios. */
final class Twitter extends Analizador
{
    public const string RED = 'twitter';
    public const array DOMINIOS = ['twitter.com', 'x.com'];
    protected const array RESERVADOS = ['home', 'i', 'search', 'explore', 'hashtag', 'intent', 'share', 'settings', 'login', 'notifications', 'messages', 'compose', 'tos', 'privacy'];
    protected const array PUBLICACIONES = ['/status(es)?/\\d+'];

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (@anaejemplo) / X», «Ana Ejemplo (@anaejemplo) on Twitter»
        return self::perfilDeTitulo(
            $d['meta']['og:title'] ?? ($d['meta']['twitter:title'] ?? ($d['titulo'] ?? null)),
            $d['meta']['og:description'] ?? ($d['meta']['twitter:description'] ?? null),
            $this->usuarioDeRuta($url),
            '\w{1,15}',
        );
    }
}

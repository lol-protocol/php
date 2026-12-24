<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class Instagram extends Analizador
{
    public const string RED = 'instagram';
    public const array DOMINIOS = ['instagram.com', 'instagr.am'];
    protected const array RESERVADOS = ['p', 'reel', 'reels', 'tv', 'explore', 'stories', 'accounts', 'direct', 'about', 'web'];
    protected const array PUBLICACIONES = ['^(/[^/]+)?/(p|reel|reels|tv)/[^/]+', '^/stories/'];

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (@ana.ejemplo) • Fotos y videos de Instagram»
        [$nombre, $usuario] = self::nombreYUsuario(self::titulo($d));
        $usuario ??= $this->usuarioDeRuta($url);

        // «1,234 Followers, 56 Following, 78 Posts - Ana (@ana) on Instagram: "la biografía"».
        // Los contadores de seguidores no se guardan: solo la biografía, si viene.
        $descripcion = null;
        $texto = self::descripcion($d);
        if ($texto !== null
            && preg_match('/(?:on|en) Instagram:\s*[“"«](.*)[”"»]\s*$/su', $texto, $m) === 1) {
            $descripcion = $m[1];
        }

        return ['usuario' => $usuario, 'nombre' => $nombre, 'descripcion' => $descripcion];
    }
}

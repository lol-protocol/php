<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Canal de YouTube (no videos). */
final class YouTube extends Analizador
{
    public const string RED = 'youtube';
    public const array DOMINIOS = ['youtube.com', 'youtu.be'];
    protected const array PUBLICACIONES = ['^/(watch|shorts|live|embed|clip|playlist)(/|$)'];
    protected const array DOMINIOS_DE_PUBLICACION = ['youtu.be'];

    protected function extraer(array $d, ?string $url): array
    {
        return [
            'usuario' => self::usuarioConArroba($url),
            'nombre' => $d['meta']['og:title'] ?? ($d['persona']['nombre'] ?? null),
            'descripcion' => self::descripcion($d),
        ];
    }
}

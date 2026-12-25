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
            // «/@ana», o las direcciones de canal de antes de los @nombres: «/channel/UC…», «/c/Ana» y «/user/ana».
            'usuario' => self::usuarioConArroba($url) ?? self::deLaDireccion($url, '#/(?:channel|c|user)/([^/?\#]+)#i'),
            'nombre' => $d['meta']['og:title'] ?? ($d['persona']['nombre'] ?? null),
            'descripcion' => self::descripcion($d),
        ];
    }
}

<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class Threads extends Analizador
{
    public const string RED = 'threads';
    public const array DOMINIOS = ['threads.net', 'threads.com'];
    protected const array PUBLICACIONES = ['/post/'];

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (@ana.ejemplo) • Threads, Say more»
        return self::perfilDeTitulo(self::titulo($d), self::descripcion($d), self::usuarioConArroba($url));
    }
}

<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class Threads extends Analizador
{
    public function red(): string
    {
        return 'threads';
    }

    public function dominios(): array
    {
        return ['threads.net', 'threads.com'];
    }

    protected function patronesDePublicacion(): array
    {
        return ['/post/'];
    }

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (@ana.ejemplo) • Threads, Say more»
        return self::perfilDeTitulo(self::titulo($d), self::descripcion($d), self::usuarioConArroba($url));
    }
}

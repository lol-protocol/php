<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class TikTok extends Analizador
{
    public function red(): string
    {
        return 'tiktok';
    }

    public function dominios(): array
    {
        return ['tiktok.com'];
    }

    protected function patronesDePublicacion(): array
    {
        return ['/(video|photo)/\\d+'];
    }

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (@ana.ejemplo) Official | TikTok»
        return self::perfilDeTitulo(self::titulo($d), self::descripcion($d), self::usuarioConArroba($url), '[\w.]{1,24}');
    }
}

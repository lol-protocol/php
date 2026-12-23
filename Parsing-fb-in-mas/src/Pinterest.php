<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class Pinterest extends Analizador
{
    public function red(): string
    {
        return 'pinterest';
    }

    public function dominios(): array
    {
        return ['pinterest.com', 'pin.it'];
    }

    protected function reservados(): array
    {
        return ['pin', 'search', 'ideas', 'today', 'business', 'login', 'explore'];
    }

    protected function patronesDePublicacion(): array
    {
        return ['^/pin/'];
    }

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (anaejemplo) - Perfil | Pinterest»
        return self::perfilDeTitulo(self::titulo($d), self::descripcion($d), $this->usuarioDeRuta($url), '\w{3,30}', false);
    }
}

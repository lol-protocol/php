<?php

declare(strict_types=1);

namespace ParsingFbInMas;

final class Pinterest extends Analizador
{
    public const string RED = 'pinterest';
    public const array DOMINIOS = ['pinterest.com', 'pin.it'];
    protected const array RESERVADOS = ['pin', 'search', 'ideas', 'today', 'business', 'login', 'explore'];
    protected const array PUBLICACIONES = ['^/pin/'];

    protected function extraer(array $d, ?string $url): array
    {
        // «Ana Ejemplo (anaejemplo) - Perfil | Pinterest»
        return self::perfilDeTitulo(self::titulo($d), self::descripcion($d), $this->usuarioDeRuta($url), '\w{3,30}', false);
    }
}

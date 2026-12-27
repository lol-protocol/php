<?php

namespace MarcalibrosApp;

/** Los colores de la marca (brand-tokens.md): su nombre en la dirección, su nombre visible y su clase CSS salen de aquí. */
final class Palette
{
    /** @var array<string, string> Nombre => color, como lo guarda el catálogo. */
    public const COLORS = ['tinta' => '#1E2A38', 'papel' => '#F4EEE1', 'ocre' => '#C98B3A', 'verde' => '#3E5C4A', 'niebla' => '#7A9CB0'];

    /** Nombre de un color de la paleta ("ocre"), o null si no es de la marca. */
    public static function nameOf(string $hex): ?string
    {
        $name = array_search(strtoupper($hex), self::COLORS, true);
        return $name === false ? null : $name;
    }
}

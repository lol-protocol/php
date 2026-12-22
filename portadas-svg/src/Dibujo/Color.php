<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

use PortadasSvg\Apoyo\Numeros;

/** Colores en formato #rrggbb: validación, mezcla y claridad. */
final class Color
{
    /** Los dos colores que no son de ninguna paleta: el código de barras y los fondos en blanco. */
    public const NEGRO = '#000000';
    public const BLANCO = '#ffffff';

    public static function valido(string $hex): bool
    {
        return preg_match('/^#[0-9a-f]{6}$/iD', $hex) === 1;
    }

    /** @return array{0: int, 1: int, 2: int} */
    public static function rgb(string $hex): array
    {
        if (!self::valido($hex)) {
            throw new \InvalidArgumentException("Color no válido: '$hex'. Usa #rrggbb.");
        }

        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    /**
     * Color a partir de tono (0–360°), saturación y luminosidad (0–1), como lo da el selector HSL de CSS.
     */
    public static function hsl(float $tono, float $saturacion, float $luminosidad): string
    {
        $tono = fmod(fmod($tono, 360.0) + 360.0, 360.0);
        $croma = (1 - abs(2 * $luminosidad - 1)) * $saturacion;
        $x = $croma * (1 - abs(fmod($tono / 60, 2) - 1));
        $base = $luminosidad - $croma / 2;
        [$r, $g, $b] = match (true) {
            $tono < 60 => [$croma, $x, 0.0],
            $tono < 120 => [$x, $croma, 0.0],
            $tono < 180 => [0.0, $croma, $x],
            $tono < 240 => [0.0, $x, $croma],
            $tono < 300 => [$x, 0.0, $croma],
            default => [$croma, 0.0, $x],
        };
        $canal = static fn (float $valor): int => (int) Numeros::redondear(($valor + $base) * 255, 0);

        return sprintf('#%02x%02x%02x', $canal($r), $canal($g), $canal($b));
    }

    /** Mezcla `desde` y `hacia`: con proporción 0 queda `desde`, con 1 queda `hacia`. */
    public static function mezclar(string $desde, string $hacia, float $proporcion): string
    {
        [$r1, $g1, $b1] = self::rgb($desde);
        [$r2, $g2, $b2] = self::rgb($hacia);
        $mezcla = static fn (int $a, int $b): int => (int) Numeros::redondear($a + ($b - $a) * $proporcion, 0);

        return sprintf('#%02x%02x%02x', $mezcla($r1, $r2), $mezcla($g1, $g2), $mezcla($b1, $b2));
    }

    /** Contraste entre dos colores, de 1 a 21 (la fórmula de las pautas de accesibilidad WCAG): 4,5 o más se lee bien. */
    public static function contraste(string $a, string $b): float
    {
        $luz = static function (string $hex): float {
            [$r, $g, $b] = self::rgb($hex);
            $canal = static fn (int $c): float => ($c / 255) <= 0.03928 ? ($c / 255) / 12.92 : ((($c / 255) + 0.055) / 1.055) ** 2.4;

            return 0.2126 * $canal($r) + 0.7152 * $canal($g) + 0.0722 * $canal($b);
        };
        [$mas, $menos] = $luz($a) >= $luz($b) ? [$luz($a), $luz($b)] : [$luz($b), $luz($a)];

        return ($mas + 0.05) / ($menos + 0.05);
    }

    /** Luma perceptual por encima de la mitad: el color se lee como claro. */
    public static function esClaro(string $hex): bool
    {
        [$r, $g, $b] = self::rgb($hex);

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255 > 0.5;
    }
}

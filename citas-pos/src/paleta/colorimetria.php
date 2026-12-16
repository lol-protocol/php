<?php

declare(strict_types=1);

/**
 * La parte numérica de la comprobación de la paleta: del color de una categoría al contraste contra el fondo y a la
 * distancia entre dos colores, a simple vista y con daltonismo.
 */

/** @return array{float, float, float} RGB lineal */
function rgbLineal(string $hex): array
{
    $canales = array_map(
        static function (string $canal): float {
            $s = hexdec($canal) / 255;
            return $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        },
        str_split(ltrim($hex, '#'), 2)
    );
    return [$canales[0], $canales[1], $canales[2]];
}

/** @param array{float, float, float} $rgb RGB lineal */
function luminancia(array $rgb): float
{
    return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
}

function contraste(string $hexA, string $hexB): float
{
    $luminanciaA = luminancia(rgbLineal($hexA));
    $luminanciaB = luminancia(rgbLineal($hexB));
    return (max($luminanciaA, $luminanciaB) + 0.05) / (min($luminanciaA, $luminanciaB) + 0.05);
}

/**
 * @param array{float, float, float} $rgb RGB lineal
 * @return array{float, float, float} L*, a*, b* (D65)
 */
function aLab(array $rgb): array
{
    $x = 0.4124564 * $rgb[0] + 0.3575761 * $rgb[1] + 0.1804375 * $rgb[2];
    $y = 0.2126729 * $rgb[0] + 0.7151522 * $rgb[1] + 0.0721750 * $rgb[2];
    $z = 0.0193339 * $rgb[0] + 0.1191920 * $rgb[1] + 0.9503041 * $rgb[2];
    $f = static fn (float $t): float => $t > 216 / 24389 ? $t ** (1 / 3) : ((24389 / 27) * $t + 16) / 116;
    $fx = $f($x / 0.95047);
    $fy = $f($y);
    $fz = $f($z / 1.08883);
    return [116 * $fy - 16, 500 * ($fx - $fy), 200 * ($fy - $fz)];
}

/**
 * @param array{float, float, float} $rgb RGB lineal
 * @param array<int, array<int, float>> $matriz
 * @return array{float, float, float}
 */
function simularDaltonismo(array $rgb, array $matriz): array
{
    $simulado = [];
    foreach ($matriz as $fila) {
        $simulado[] = min(1.0, max(0.0, $fila[0] * $rgb[0] + $fila[1] * $rgb[1] + $fila[2] * $rgb[2]));
    }
    return [$simulado[0], $simulado[1], $simulado[2]];
}

/**
 * @param array{float, float, float} $labA
 * @param array{float, float, float} $labB
 */
function deltaE(array $labA, array $labB): float
{
    return sqrt(($labA[0] - $labB[0]) ** 2 + ($labA[1] - $labB[1]) ** 2 + ($labA[2] - $labB[2]) ** 2);
}

<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/**
 * El complemento de un código de barras: el EAN-5 (el precio de un libro: `51995` es 19,95 en dólares) o el EAN-2
 * (el número de una revista), como módulos negros (`1`) y blancos (`0`). Va a la derecha del EAN-13, con los dígitos
 * encima de las barras.
 */
final class Complemento
{
    private const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
    private const G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
    /** La paridad (L o G) de los cinco dígitos del EAN-5, según su dígito de control. */
    private const PARIDAD_DE_CINCO = ['GGLLL', 'GLGLL', 'GLLGL', 'GLLLG', 'LGGLL', 'LLGGL', 'LLLGG', 'LGLGL', 'LGLLG', 'LLGLG'];
    /** La paridad de los dos dígitos del EAN-2, según el número módulo 4. */
    private const PARIDAD_DE_DOS = ['LL', 'LG', 'GL', 'GG'];

    /** Los módulos de un EAN-5 (47) o un EAN-2 (20): la guarda `1011` y los dígitos, separados por `01`. */
    public static function modulos(string $digitos): string
    {
        if (!self::valido($digitos)) {
            throw new \InvalidArgumentException("«{$digitos}» no es un complemento de 2 ni de 5 dígitos.");
        }
        $paridad = strlen($digitos) === 5 ? self::PARIDAD_DE_CINCO[self::control($digitos)] : self::PARIDAD_DE_DOS[(int) $digitos % 4];
        $partes = [];
        foreach (str_split($digitos) as $i => $digito) {
            $partes[] = ($paridad[$i] === 'L' ? self::L : self::G)[(int) $digito];
        }

        return '1011' . implode('01', $partes);
    }

    /** Si el texto son exactamente 2 o 5 dígitos. */
    public static function valido(string $digitos): bool
    {
        return preg_match('/^(?:\d{2}|\d{5})$/D', $digitos) === 1;
    }

    /** El dígito de control del EAN-5, que no se escribe: solo decide qué dígitos llevan la codificación G. */
    private static function control(string $cinco): int
    {
        $d = array_map('intval', str_split($cinco));

        return (3 * ($d[0] + $d[2] + $d[4]) + 9 * ($d[1] + $d[3])) % 10;
    }
}

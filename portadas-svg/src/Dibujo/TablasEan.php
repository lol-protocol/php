<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/** Las tablas de codificación de un EAN-13: los dígitos en L, G y R (7 módulos cada uno) y qué lleva cada posición. */
final class TablasEan
{
    public const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
    public const G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
    public const R = ['1110010', '1100110', '1101100', '1000010', '1011100', '1001110', '1010000', '1000100', '1001000', '1110100'];
    /** Qué codificación (L o G) lleva cada uno de los seis primeros dígitos, según el primer dígito del EAN. */
    public const PARIDAD = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];
}

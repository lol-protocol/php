<?php

declare(strict_types=1);


/** Lectura de un EAN-13 con las tablas inversas. */

/** Lee los dígitos de unos módulos con las tablas inversas (L, G y R), para comprobar la codificación sin repetirla. */
function decodificarEan(string $modulos): string
{
    $l = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
    $g = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
    $r = array_map(static fn (string $codigo): string => strtr($codigo, '01', '10'), $l);
    $paridades = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];
    $digitos = '';
    $paridad = '';
    for ($i = 0; $i < 6; $i++) {
        $siete = substr($modulos, 3 + 7 * $i, 7);
        if (($d = array_search($siete, $l, true)) !== false) {
            $paridad .= 'L';
        } elseif (($d = array_search($siete, $g, true)) !== false) {
            $paridad .= 'G';
        } else {
            throw new RuntimeException("módulos {$siete} no son un dígito");
        }
        $digitos .= $d;
    }
    for ($i = 0; $i < 6; $i++) {
        $d = array_search(substr($modulos, 50 + 7 * $i, 7), $r, true);
        if ($d === false) {
            throw new RuntimeException('módulos de la derecha que no son un dígito');
        }
        $digitos .= $d;
    }
    $primero = array_search($paridad, $paridades, true);
    if ($primero === false) {
        throw new RuntimeException("paridad {$paridad} desconocida");
    }

    return $primero . $digitos;
}

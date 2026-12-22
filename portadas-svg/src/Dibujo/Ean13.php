<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

use PortadasSvg\Libro\Isbn;
use PortadasSvg\Libro\Issn;

/**
 * El código de barras EAN-13 de un ISBN, como módulos: cada módulo es una franja de ancho fijo, negra (`1`) o blanca
 * (`0`). Un EAN-13 son 95 módulos: guarda de inicio (101), seis dígitos con la codificación L o G según el primer
 * dígito, guarda central (01010), seis dígitos en R y guarda final (101). El primer dígito no se dibuja: lo da el patrón
 * de L y G de los otros seis.
 */
final class Ean13
{
    /** Cuántos módulos tiene el código sin contar las zonas en blanco de los lados. */
    public const MODULOS = 95;

    /**
     * Los 13 dígitos del EAN de un ISBN-13 o ISBN-10 con el dígito de control bien (un ISBN-10 se pasa a 978 + sus
     * nueve primeros dígitos + el control nuevo), o null si el texto no es un ISBN válido.
     */
    public static function desdeIsbn(string $isbn): ?string
    {
        if (!Isbn::valido($isbn)) {
            return null;
        }
        $limpio = Isbn::limpiar($isbn);
        $base = strlen($limpio) === 13 ? substr($limpio, 0, 12) : '978' . substr($limpio, 0, 9);

        return $base . self::control($base);
    }

    /**
     * Los 13 dígitos del EAN de un ISSN con el dígito de control bien: el prefijo 977, sus siete primeros dígitos, dos de
     * variante (`00` por defecto: la edición de siempre) y el control del EAN. Null si el texto no es un ISSN válido.
     */
    public static function desdeIssn(string $issn, string $variante = '00'): ?string
    {
        if (!Issn::valido($issn) || preg_match('/^\d{2}$/D', $variante) !== 1) {
            return null;
        }
        $base = '977' . substr(Issn::limpiar($issn), 0, 7) . $variante;

        return $base . self::control($base);
    }

    /** El dígito de control de los 12 primeros dígitos de un EAN-13. */
    public static function control(string $doce): string
    {
        $suma = 0;
        for ($i = 0; $i < 12; $i++) {
            $suma += (int) $doce[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (string) ((10 - $suma % 10) % 10);
    }

    /** Los 95 módulos de un EAN de 13 dígitos, como una cadena de `0` y `1`. */
    public static function modulos(string $ean): string
    {
        if (preg_match('/^\d{13}$/D', $ean) !== 1 || $ean[12] !== self::control(substr($ean, 0, 12))) {
            throw new \InvalidArgumentException("«{$ean}» no es un EAN-13 válido.");
        }
        $paridad = TablasEan::PARIDAD[(int) $ean[0]];
        $salida = '101';
        for ($i = 1; $i <= 6; $i++) {
            $salida .= ($paridad[$i - 1] === 'L' ? TablasEan::L : TablasEan::G)[(int) $ean[$i]];
        }
        $salida .= '01010';
        for ($i = 7; $i <= 12; $i++) {
            $salida .= TablasEan::R[(int) $ean[$i]];
        }

        return $salida . '101';
    }
}

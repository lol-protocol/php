<?php

declare(strict_types=1);

namespace PortadasSvg\Apoyo;

/** Números escritos a mano en una celda de una hoja de cálculo, y números escritos para el lector o para un SVG. */
final class Numeros
{
    /**
     * Un número decimal con punto o con coma (`5.6` o `5,6`), o null si el texto no es un número. Sin signo, a menos
     * que se pida (para un ángulo). No admite miles (`1.000`), notación científica ni espacios.
     */
    public static function decimal(string $valor, bool $conSigno = false): ?float
    {
        if (preg_match($conSigno ? '/^-?\d+(?:[.,]\d+)?$/D' : '/^\d+(?:[.,]\d+)?$/D', $valor) !== 1) {
            return null;
        }

        return (float) str_replace(',', '.', $valor);
    }

    /** Un número con a lo sumo `$decimales` decimales y sin ceros sobrantes ni separador suelto: 135, 4,8 o 461.6 según `$separador`. */
    public static function sinCeros(float $valor, int $decimales, string $separador = '.'): string
    {
        $texto = number_format($valor, $decimales, $separador, '');

        return str_contains($texto, $separador) ? rtrim(rtrim($texto, '0'), $separador) : $texto;
    }

    /** Milímetros con coma decimal y sin ceros sobrantes: 461,6 y 135, no 461,60 ni 135,00. */
    public static function mm(float $mm): string
    {
        return self::sinCeros($mm, 2, ',');
    }
}

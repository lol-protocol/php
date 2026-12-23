<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** Operaciones comunes sobre las letras de un texto (caracteres Unicode, no bytes). */
final class Letras
{
    /**
     * Un tramo de una lista de letras, vuelto texto.
     *
     * @param list<string> $letras
     */
    public static function trozo(array $letras, int $desde, ?int $largo = null): string
    {
        return implode('', array_slice($letras, $desde, $largo));
    }

    /**
     * Las letras que se dan, sin repetir y en el orden en que salen.
     *
     * @param iterable<string> $letras
     */
    public static function sinRepetir(iterable $letras): string
    {
        $vistas = [];
        foreach ($letras as $letra) {
            $vistas[$letra] = true;
        }

        return implode('', array_keys($vistas));
    }

    /**
     * El texto, o sus primeras letras con «…» al final si pasa de `$maximo` letras (los puntos cuentan en el máximo).
     */
    public static function acortar(string $texto, int $maximo): string
    {
        return mb_strlen($texto) > $maximo ? rtrim(mb_substr($texto, 0, $maximo - 1)) . '…' : $texto;
    }
}

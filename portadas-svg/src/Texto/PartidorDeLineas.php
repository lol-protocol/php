<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/**
 * Parte un texto en líneas que caben en un ancho dado (lo dice `$cabe`): por palabras, y una palabra más larga que la línea,
 * por letras. Es lo que `Texto` usa para envolver y para ajustar.
 */
final class PartidorDeLineas
{
    /**
     * Lo que separa palabras: cualquier espacio menos los de no ruptura (U+00A0, U+202F, U+2007, U+2060), que unen
     * lo que está a sus lados («siglo II», «200 páginas») para que no se parta entre dos líneas.
     */
    public const ESPACIOS = '[^\S\x{00A0}\x{202F}\x{2007}\x{2060}]+';

    /**
     * Signos de cierre y de pausa del chino, el japonés y el coreano (`。`, `、`, `」`, `！`, `ー`…): una línea no empieza con ellos.
     */
    private const NO_EMPIEZA_LINEA = '/^[\x{3001}\x{3002}\x{FF0C}\x{FF0E}\x{FF01}\x{FF1F}\x{FF1A}\x{FF1B}\x{30FB}\x{30FC}\x{3009}\x{300B}\x{300D}\x{300F}\x{3011}\x{FF09}\x{FF3D}\x{FF5D}]/u';

    /**
     * Acorta `texto` hasta que, con «…» al final, cabe. Si ya cabe con los puntos puestos, no le quita nada:
     * los puntos solo avisan de que el texto sigue.
     *
     * @param callable(string): bool $cabe
     */
    public static function conPuntos(string $texto, callable $cabe): string
    {
        $letras = mb_str_split($texto);
        for ($largo = count($letras); $largo >= 1; $largo--) {
            $candidato = rtrim(implode('', array_slice($letras, 0, $largo))) . '…';
            if ($cabe($candidato)) {
                return $candidato;
            }
        }

        return '…';
    }

    /**
     * @param callable(string): bool $cabe si una línea cabe en el ancho disponible
     * @return list<string>
     */
    public static function lineasDeParrafo(string $parrafo, callable $cabe): array
    {
        $lineas = [];
        $actual = '';
        foreach (preg_split('/' . self::ESPACIOS . '/u', trim($parrafo), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            // Una palabra más ancha que la línea se parte por letras.
            while (!$cabe($palabra)) {
                if ($actual !== '') {
                    $lineas[] = $actual;
                    $actual = '';
                }
                [$trozo, $palabra] = self::partir($palabra, $cabe);
                $lineas[] = $trozo;
                if ($palabra === '') {
                    continue 2;
                }
            }

            if ($actual === '') {
                $actual = $palabra;
            } elseif ($cabe($actual . ' ' . $palabra)) {
                $actual .= ' ' . $palabra;
            } else {
                $lineas[] = $actual;
                $actual = $palabra;
            }
        }
        if ($actual !== '') {
            $lineas[] = $actual;
        }

        return $lineas;
    }

    /**
     * Parte una palabra en el trozo más largo que cabe (al menos una letra) y lo que sobra. Si lo que sobra empezara con un
     * signo de cierre (`。`), la última letra del trozo pasa a la línea de abajo para que no quede solo.
     *
     * @param callable(string): bool $cabe
     * @return array{string, string}
     */
    private static function partir(string $palabra, callable $cabe): array
    {
        $letras = mb_str_split($palabra);
        $n = 1;
        while ($n < count($letras) && $cabe(implode('', array_slice($letras, 0, $n + 1)))) {
            $n++;
        }
        while ($n > 1 && preg_match(self::NO_EMPIEZA_LINEA, $letras[$n]) === 1) {
            $n--;
        }

        return [implode('', array_slice($letras, 0, $n)), implode('', array_slice($letras, $n))];
    }
}

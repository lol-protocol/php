<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/** El texto partido en espacios, palabras y signos. */
final class TrozosDeTexto
{
    /**
     * Parte un texto en espacios y palabras. Si a una palabra le pegan signos de puntuación o símbolos
     * (`«palabra»`, `palabra.`) y lo que queda está en `$palabras`, también los separa, para encontrarla.
     *
     * @param array<string, mixed> $palabras las palabras compuestas de antemano, por clave
     * @return list<string>
     */
    public static function de(string $texto, array $palabras): array
    {
        $trozos = [];
        foreach (preg_split('/(\s+)/u', $texto, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $trozo) {
            if (isset($palabras[$trozo]) || trim($trozo) === '' || $palabras === []) {
                $trozos[] = $trozo;
            } elseif (preg_match('/^([\p{P}\p{S}]*)(.+?)([\p{P}\p{S}]*)$/su', $trozo, $m) === 1 && isset($palabras[$m[2]])) {
                foreach ([$m[1], $m[2], $m[3]] as $parte) {
                    if ($parte !== '') {
                        $trozos[] = $parte;
                    }
                }
            } else {
                $trozos[] = $trozo;
            }
        }

        return $trozos;
    }
}

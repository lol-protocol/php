<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

use PortadasSvg\Texto\Fuentes\ContornosDeLetras;
use PortadasSvg\Texto\Fuentes\ContornosExtra;
use PortadasSvg\Texto\Fuentes\FuentesIncrustadas;

/**
 * Lo que el resto del generador necesita de las fuentes, en un solo sitio: la fuente incrustada en el SVG
 * (`FuentesIncrustadas`), el contorno de cada letra para el texto a trazos (`ContornosDeLetras`) y las letras y palabras
 * extra que pone quien usa el generador (`ContornosExtra`). El índice de trozos que las une está en `IndiceDeFuentes`.
 */
final class Fuentes
{
    /** Valor de `font-family`: la fuente incrustada y, por si falla, otras parecidas. */
    public static function pila(string $familia): string
    {
        return FuentesIncrustadas::pila($familia);
    }

    /**
     * Bloque `<style>` con los @font-face que hacen falta, o nada si no se usa ninguno.
     *
     * @param array<string, array{familia: string, estilo: string, peso: int, texto: string}> $caras por cualquier clave
     */
    public static function estilo(array $caras): string
    {
        return FuentesIncrustadas::estilo($caras);
    }

    /**
     * El contorno de una letra, para escribir el texto a trazos en lugar de con la fuente: su avance y su trazado SVG, en
     * milésimas de em y con la línea base en y = 0. Si la cara no la tiene, el de las letras extra; null si tampoco.
     *
     * @return array{int, string}|null
     */
    public static function contorno(string $familia, string $estilo, int $peso, int $codigo): ?array
    {
        return ContornosDeLetras::de($familia, $estilo, $peso, $codigo) ?? ContornosExtra::letras()[$codigo] ?? null;
    }

    /** Usa otra carpeta de contornos extra (por defecto `datos/extra/`). */
    public static function usarExtras(string $carpeta): void
    {
        ContornosExtra::usar($carpeta);
    }

    /**
     * Las letras de las fuentes extra, por código: su avance y su trazado.
     *
     * @return array<int, array{int, string}>
     */
    public static function extras(): array
    {
        return ContornosExtra::letras();
    }

    /**
     * Las palabras compuestas de antemano (árabe, hebreo…) de las fuentes extra.
     *
     * @return array<string, array{int, bool, list<array{int, int, string}>}>
     */
    public static function formas(): array
    {
        return ContornosExtra::palabras();
    }

    /** Una huella de las fuentes extra, para saber si cambiaron desde la última vez que se escribió un libro. */
    public static function huellaExtras(): string
    {
        return ContornosExtra::huella();
    }

    /**
     * Parte un texto en espacios y palabras. Si a una palabra le pegan signos de puntuación o símbolos
     * (`«palabra»`, `palabra.`) y lo que queda está en `$palabras`, también los separa, para encontrarla.
     *
     * @param array<string, mixed> $palabras las palabras compuestas de antemano, por clave
     * @return list<string>
     */
    public static function trozos(string $texto, array $palabras): array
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

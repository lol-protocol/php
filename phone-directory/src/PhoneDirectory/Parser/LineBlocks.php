<?php

namespace PhoneDirectory\Parser;

/**
 * Parte las líneas de un directorio en bloques y registros de una sola línea. Los dos parsers (el de un idioma y el
 * multilingüe) recorrían las líneas con el mismo bucle; lo único que cambia entre ellos es qué línea separa
 * registros y cómo se lee un registro de una sola línea, y eso se pasa como función.
 *
 * Cada vez que algo está completo se entrega un elemento:
 *  - `['block' => list<string>, 'start' => int]`: un bloque de líneas (con el número de su primera línea), cerrado por
 *    un separador, por un registro de una sola línea o por el final;
 *  - `['single' => array, 'line' => int]`: un registro de una sola línea, tal como lo devolvió `$singleLine`.
 * Un bloque abierto siempre se entrega antes del registro de una línea que lo cierra, así que el orden de las
 * entradas es el de las líneas.
 */
final class LineBlocks
{
    /** A line of dashes, equals signs, underscores or asterisks ("-----", "= = ="), which ends the record above it. */
    public static function isSeparator(string $line): bool
    {
        return preg_match('/^(?:[-=_*]\s*){2,}$/', $line) === 1;
    }

    /**
     * @template T of array<string, mixed>
     * @param iterable<string> $lines
     * @param callable(string): bool $isSeparator recibe la línea ya recortada
     * @param callable(string): (T|null) $singleLine la línea ya recortada como registro, o null
     * @return \Generator<int, array{block: list<string>, start: int}|array{single: T, line: int}>
     */
    public static function split(iterable $lines, callable $isSeparator, callable $singleLine): \Generator
    {
        $buffer = [];
        $bufferStart = 0;
        $lineNumber = 0;

        foreach ($lines as $line) {
            $lineNumber++;
            $trimmed = LineSpaces::trim($line);

            $closesBlock = $trimmed === '' || $isSeparator($trimmed);
            $single = $closesBlock ? null : $singleLine($trimmed);

            // A blank line, a separator and a one-line record all close the block that was open.
            if ($closesBlock || $single !== null) {
                if ($buffer !== []) {
                    yield ['block' => $buffer, 'start' => $bufferStart];
                    $buffer = [];
                }
                if ($single !== null) {
                    yield ['single' => $single, 'line' => $lineNumber];
                }
                continue;
            }

            if ($buffer === []) {
                $bufferStart = $lineNumber;
            }
            $buffer[] = $trimmed;
        }

        if ($buffer !== []) {
            yield ['block' => $buffer, 'start' => $bufferStart];
        }
    }
}

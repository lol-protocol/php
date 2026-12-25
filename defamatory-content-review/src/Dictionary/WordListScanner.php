<?php

namespace DefamatoryContentReview\Dictionary;

/**
 * Busca términos del diccionario en un texto, en dos pasos: (1) por ventanas
 * de 1 a 5 tokens, para entradas multipalabra ("hijo de puta") y la parte
 * ofensiva de un compuesto ("Jean-Cul" -> "cul"); (2) por palabra entera sin
 * separadores intercalados ni símbolos de hacker ("pu-ta", "p~u~t~a",
 * "1d!0t4"), en WholeWords: el paso 1 no los ve (y es el único camino para
 * los 16 idiomas sin reglas fonéticas). Las escrituras sin espacios se parten con WordSegmenter.
 *
 * @phpstan-type ScanEntry array{original: string, category: string, riskType: string, severity: string, nameCollision: bool, ambiguous?: bool, targeted?: bool|null, whenTargeted?: string|null, generated?: bool, repeat?: string, prefix?: string, context?: string}
 * @phpstan-type RawMatch array{found: string, original: string, category: string, riskType: string, severity: string, nameCollision: bool, ambiguous?: bool, targeted?: bool|null, whenTargeted?: string|null, generated?: bool, repeat?: string, prefix?: string, context?: string}
 * @phpstan-type PositionedMatch array{found: string, start: int, end: int, original: string, category: string, riskType: string, severity: string, nameCollision: bool, ambiguous?: bool, targeted?: bool|null, whenTargeted?: string|null, generated?: bool, repeat?: string, prefix?: string, context?: string}
 */
final class WordListScanner
{
    /** Frontera entre tokens: espacios y la puntuación que separa palabras («¡idiota!», «(rata)», «puta?»). */
    private const BETWEEN_WORDS = '/[\s\-.,_·!¡?¿;:"“”„«»()\[\]{}…]+/u';
    /** Largo máximo de una entrada multipalabra («hijo de la gran puta»). */
    private const MAX_WORDS = 5;
    /** Separador intercalado dentro de una palabra: no parte un término. */
    private const INSIDE_WORD = '/[\-.,_·\'’]+/u';

    /** Quita los separadores intercalados. Lo usa también `WordList::normalize()`: si la clave del índice
     * conservara el guion, ninguna búsqueda llegaría a la entrada "half-breed". */
    public static function stripInsideWord(string $word): string
    {
        // Con bytes que no son UTF-8 válido preg_replace devuelve null: la palabra queda como estaba, no un TypeError.
        return preg_replace(self::INSIDE_WORD, '', $word) ?? $word;
    }

    /**
     * @param callable(string):(ScanEntry|null) $search normalizado => datos del término
     * @return array<int,RawMatch> cada coincidencia con su 'found'
     */
    public static function scan(string $text, callable $search): array
    {
        $split = PREG_SPLIT_NO_EMPTY | PREG_SPLIT_OFFSET_CAPTURE;
        $tokens = array_merge([], ...array_map(WordSegmenter::split(...), preg_split(self::BETWEEN_WORDS, $text, -1, $split) ?: []));
        $matches = self::scanWindows($tokens, $search, $text);

        $matches = WholeWords::apply($text, $search, $matches);

        return array_map(static function (array $match): array {
            unset($match['start'], $match['end']);

            return $match;
        }, $matches);
    }

    /**
     * @param array<int,array{0:string,1:int}> $tokens texto y posición (offset capture)
     * @param callable(string):(ScanEntry|null) $search
     * @return array<int,PositionedMatch> cada coincidencia incluye 'start' y 'end' (posición en el texto original)
     */
    private static function scanWindows(array $tokens, callable $search, string $text): array
    {
        $matches = [];
        $count = count($tokens);
        $lengths = array_map(static fn(array $token): int => mb_strlen($token[0]), $tokens);

        for ($i = 0; $i < $count; $i++) {
            for ($span = min(self::MAX_WORDS, $count - $i); $span >= 1; $span--) {
                $slice = array_slice($tokens, $i, $span);
                $phrase = $slice[0][0];
                for ($k = 1; $k < $span; $k++) { // pegadas si eran contiguas (japonés, tailandés…), con espacio si no
                    $phrase .= ($slice[$k - 1][1] + strlen($slice[$k - 1][0]) === $slice[$k][1] ? '' : ' ') . $slice[$k][0];
                }
                $found = $search($phrase) ?? self::searchSyllables($slice, array_slice($lengths, $i, $span), $search, $text);

                if ($found !== null) {
                    $last = $slice[count($slice) - 1];
                    $matches[] = $found + [
                        'found' => $phrase,
                        'start' => $slice[0][1],
                        'end' => $last[1] + strlen($last[0]),
                    ];
                    $i += $span - 1; // un token ya consumido por una frase larga no vuelve a contarse
                    break;
                }
            }
        }

        return $matches;
    }

    /**
     * Una palabra partida en sílabas: «hi jo de pu ta», «pu\nta», «pu   ta». Trozos de 2 o 3 letras, alguno
     * de 2; si son sólo dos, separados por algo más que un espacio: «la mer de Chine» no es «merde».
     *
     * @param array<int,array{0:string,1:int}> $slice
     * @param array<int,int> $lengths las letras de cada trozo
     * @param callable(string):(ScanEntry|null) $search
     * @return ScanEntry|null
     */
    private static function searchSyllables(array $slice, array $lengths, callable $search, string $text): ?array
    {
        if (count($lengths) < 2 || max($lengths) > 3 || min($lengths) !== 2) {
            return null;
        }
        $gap = substr($text, $slice[0][1] + strlen($slice[0][0]), $slice[1][1] - $slice[0][1] - strlen($slice[0][0]));

        return count($slice) > 2 || $gap !== ' ' ? $search(implode('', array_column($slice, 0))) : null;
    }
}

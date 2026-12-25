<?php

namespace DefamatoryContentReview\Dictionary;

use DefamatoryContentReview\Normalization\{AccentFolding, EvasionCleaner, Leetspeak, PlainLatin, PlainNative, ScriptFolding};

/**
 * De un término a su clave de búsqueda: minúsculas, sin tildes, leet resuelto, sin separadores intercalados y con las
 * variantes de cada escritura («ΜΑΛΑΚΑΣ», «козел», «مـدمـن»). `one()` vale para cualquier texto; `all()` da lo mismo
 * para una lista, pero pasa juntas las palabras corrientes, que son casi todo un diccionario: eso es lo que hace que
 * cargarlo no tarde. Colaborador de WordList.
 */
final class TermNormalizer
{
    public static function one(string $word, string $language): string
    {
        if (preg_match('/[^\x00-\x7F]|[<&]/', $word) !== 1) { // ASCII sin etiquetas ni entidades: no hay trucos ni tildes que deshacer
            return Leetspeak::unleet(WordListScanner::stripInsideWord(preg_replace('/\s+/', ' ', strtolower(trim($word))) ?? $word));
        }
        $word = trim(EvasionCleaner::clean($word, $language));

        return self::fold(preg_replace('/\s+/u', ' ', mb_strtolower($word, 'UTF-8')) ?? $word, $language);
    }

    /**
     * @param list<string> $words
     * @return array<int,string> la clave de cada una, con su misma posición
     */
    public static function all(array $words, string $language): array
    {
        $plain = preg_grep(self::plainPattern($language), $words) ?: [];
        // Ningún paso de fold() toca ni mira más allá de un salto de línea, y una palabra corriente no lo trae.
        $keys = $plain === [] ? [] : array_combine(array_keys($plain), explode("\n", self::fold(mb_strtolower(implode("\n", $plain), 'UTF-8'), $language)));
        foreach ($words as $i => $word) {
            $keys[$i] ??= self::one($word, $language);
        }

        return $keys;
    }

    /** Palabras de una sola escritura corriente, separadas por un espacio, un guion o un apóstrofo: EvasionCleaner las deja igual. */
    private static function plainPattern(string $language): string
    {
        $latin = '[A-Za-z0-9' . PlainLatin::LETTERS . ']+';
        $native = PlainNative::lettersOf($language);
        $words = "{$latin}(?:[ '-]{$latin})*" . ($native === '' ? '' : "|[{$native}]+(?:[ '-][{$native}]+)*");

        return "/^(?:{$words})$/Du";
    }

    /** Los pasos que quedan para un texto limpio y en minúsculas. */
    private static function fold(string $text, string $language): string
    {
        return ScriptFolding::fold(AccentFolding::fold(Leetspeak::unleet(WordListScanner::stripInsideWord($text)), $language));
    }
}

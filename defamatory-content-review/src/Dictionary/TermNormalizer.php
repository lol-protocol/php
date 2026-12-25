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
    /** @var array<string,string> idioma => patrón de plainPattern() */
    private static array $patterns = [];
    /** Claves que se recuerdan como mucho en un remembering(). */
    private const MAX_REMEMBERED = 4096;
    /** @var array<string,array<string,string>>|null idioma => texto => clave; null: no se recuerda nada */
    private static ?array $remembered = null;

    /**
     * Mientras corre `$task`, un texto repetido no se normaliza dos veces: el chat busca los mismos grupos de palabras en
     * el diccionario y en los temas. Al terminar se olvida todo, así ningún mensaje queda guardado en memoria.
     *
     * @template T
     * @param callable():T $task
     * @return T
     */
    public static function remembering(callable $task): mixed
    {
        $outer = self::$remembered;
        self::$remembered ??= [];
        try {
            return $task();
        } finally {
            self::$remembered = $outer;
        }
    }

    public static function one(string $word, string $language): string
    {
        if (self::$remembered === null) {
            return self::key($word, $language);
        }
        $key = self::$remembered[$language][$word] ?? self::key($word, $language);
        if (count(self::$remembered[$language] ?? []) < self::MAX_REMEMBERED) {
            self::$remembered[$language][$word] = $key;
        }

        return $key;
    }

    private static function key(string $word, string $language): string
    {
        if (preg_match('/[^\x00-\x7F]|[<&]/', $word) !== 1) { // ASCII sin etiquetas ni entidades: no hay trucos ni tildes que deshacer
            return Leetspeak::unleet(WordListScanner::stripInsideWord(preg_replace('/\s+/', ' ', strtolower(trim($word))) ?? $word));
        }
        if (preg_match(self::plainPattern($language), $word) === 1) { // también las frases con tildes: «paso por la librería»
            return self::fold(mb_strtolower($word, 'UTF-8'), $language);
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
        if (isset(self::$patterns[$language])) {
            return self::$patterns[$language];
        }
        $latin = '[A-Za-z0-9' . PlainLatin::LETTERS . ']+';
        $native = PlainNative::lettersOf($language);
        $words = "{$latin}(?:[ '-]{$latin})*" . ($native === '' ? '' : "|[{$native}]+(?:[ '-][{$native}]+)*");

        return self::$patterns[$language] = "/^(?:{$words})$/Du";
    }

    /** Los pasos que quedan para un texto limpio y en minúsculas. */
    private static function fold(string $text, string $language): string
    {
        return ScriptFolding::fold(AccentFolding::fold(Leetspeak::unleet(WordListScanner::stripInsideWord($text)), $language));
    }
}

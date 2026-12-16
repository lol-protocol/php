<?php

namespace PhoneDirectory\Parser;

/**
 * Guesses the language of a directory from its street words: the one whose markers (and the street suffixes
 * of StreetRules) appear most; English, the baseline, when none does.
 */
final class LanguageDetector
{
    // Subset of StreetRules' street words used only to detect the language, deliberately excluding words
    // that are also ordinary English words or English street types ("plaza", "avenue", "boulevard",
    // "square", "via", "ring"): one of those appearing in an otherwise-English directory would otherwise
    // outscore English's own (zero) count and misdetect the whole file. English is this project's
    // baseline language, so detection only overrides it on genuinely distinctive vocabulary. Street
    // *extraction* for an already-known language still uses all of StreetRules' words.
    // BEGIN generated: palabras/deteccion (de data/palabras.json: no se edita aquí, ver bin/generar-palabras.php)
    private const LANGUAGE_DETECTION_MARKERS = [
        'es' => ['calle', 'avenida', 'pasaje', 'camino', 'ruta', 'carrera'],
        'fr' => ['rue', 'allée', 'cours'],
        'pt' => ['rua', 'avenida', 'praça', 'alameda', 'estrada', 'largo'],
        'de' => [], // no words of its own: detected via StreetRules::SUFFIXES only; its marker words are too ambiguous
        'it' => ['viale', 'corso', 'piazza', 'largo', 'strada'],
    ];
    // END generated: palabras/deteccion

    // Words left out of LANGUAGE_DETECTION_MARKERS because they are also English, still counted where the
    // line has a shape English doesn't use: "Via Roma 10" or "Via Roma, 10" opens the line and ends with
    // the house number, while English writes "12 Via Lane" or uses "via" mid-sentence.
    private const LANGUAGE_DETECTION_LINES = [
        'it' => "/^[ \\t]*via\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*(?:\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*)*,?\\s+\\d{1,5}[a-z]?\\b/imu",
    ];

    /** @var array<string, string|null> */
    private array $patternCache = [];

    /**
     * @param iterable<string> $chunks The whole content as one chunk, or a file line by line
     */
    public function detect(iterable $chunks): string
    {
        $scores = ['en' => 0];
        $patterns = [];
        foreach (self::LANGUAGE_DETECTION_MARKERS as $lang => $words) {
            $scores[$lang] = 0;
            $patterns[$lang] = $this->pattern($lang, $words);
        }

        foreach ($chunks as $chunk) {
            foreach ($patterns as $lang => $pattern) {
                if ($pattern !== null) {
                    $scores[$lang] += (int) preg_match_all($pattern, $chunk);
                }
                if (isset(self::LANGUAGE_DETECTION_LINES[$lang])) {
                    $scores[$lang] += (int) preg_match_all(self::LANGUAGE_DETECTION_LINES[$lang], $chunk);
                }
            }
        }

        arsort($scores);
        $best = array_key_first($scores);

        return $scores[$best] > 0 ? $best : 'en';
    }

    /** @param list<string> $words */
    private function pattern(string $language, array $words): ?string
    {
        if (!isset($this->patternCache[$language])) {
            $suffixes = StreetRules::SUFFIXES[$language] ?? [];
            if ($words === [] && $suffixes === []) {
                $this->patternCache[$language] = null;
                return null;
            }

            $parts = [];
            if ($words !== []) {
                $parts[] = '\\b(?:' . implode('|', array_map(fn($m) => preg_quote($m, '/'), $words)) . ')\\b';
            }
            foreach ($suffixes as $suffix) {
                $parts[] = preg_quote($suffix, '/') . '\\b';
            }

            $this->patternCache[$language] = '/' . implode('|', $parts) . '/iu';
        }

        return $this->patternCache[$language];
    }
}

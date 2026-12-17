<?php

namespace PhoneDirectory\Parser;

/**
 * The text of the generated word-list regions in the PHP parser, from the lists of data/palabras.json
 * (see WordListSync).
 *
 * @phpstan-import-type Lists from WordListSync
 */
final class PhpWordLists
{
    /** @param list<string> $words */
    private static function php(array $words): string
    {
        return '[' . implode(', ', array_map(fn(string $w) => "'" . addcslashes($w, "'\\") . "'", $words)) . ']';
    }

    /** @param array<string, list<string>> $byLanguage */
    private static function phpMap(array $byLanguage, string $note = ''): string
    {
        $rows = '';
        foreach ($byLanguage as $language => $words) {
            $rows .= "        '{$language}' => " . self::php($words) . ',' . ($words === [] && $note !== '' ? " // {$note}" : '') . "\n";
        }

        return $rows;
    }

    /** @param Lists $lists */
    public static function streets(array $lists): string
    {
        return '    public const SUPPORTED_LANGUAGES = ' . self::php($lists['idiomas']) . ";\n\n"
            . "    // Languages whose addresses put the house number after the street name (\"Calle Mayor 12\", \"Via Roma 10\").\n"
            . '    public const NUMBER_LAST_LANGUAGES = ' . self::php($lists['numero_al_final']) . ";\n\n"
            . "    private const MARKERS = [\n" . self::phpMap($lists['calle']) . "    ];\n\n"
            . "    // German compounds glue the street type onto the name (\"Hauptstraße\"), so these match as word endings.\n"
            . "    public const SUFFIXES = [\n" . self::phpMap($lists['sufijos_de_calle']) . "    ];\n\n"
            . "    // Street words that are also the usual abbreviation opening a name (see the class comment).\n"
            . "    private const NAME_ABBREVIATIONS = [\n" . self::phpMap($lists['abreviaturas_de_nombre']) . "    ];\n";
    }

    /** @param Lists $lists */
    public static function detection(array $lists): string
    {
        return "    private const LANGUAGE_DETECTION_MARKERS = [\n"
            . self::phpMap($lists['deteccion'], 'no words of its own: detected via StreetRules::SUFFIXES only; its marker words are too ambiguous')
            . "    ];\n";
    }

    /** @param Lists $lists */
    public static function entities(array $lists): string
    {
        return "    private const ENTITY_TYPE_MARKERS = [\n" . self::phpMap($lists['empresa']) . "    ];\n";
    }
}

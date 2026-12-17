<?php

namespace PhoneDirectory\Parser;

/**
 * The text of the generated word-list regions in the Python parser, from the lists of data/palabras.json
 * (see WordListSync).
 *
 * @phpstan-import-type Lists from WordListSync
 */
final class PythonWordLists
{
    /** @param list<string> $words */
    private static function py(array $words): string
    {
        return '[' . implode(', ', array_map(fn(string $w) => "'" . addcslashes($w, "'\\") . "'", $words)) . ']';
    }

    /** @param array<string, list<string>> $byLanguage */
    private static function pyMap(string $name, array $byLanguage, string $note = ''): string
    {
        $rows = "    {$name} = {\n";
        foreach ($byLanguage as $language => $words) {
            $rows .= "        '{$language}': " . self::py($words) . ',' . ($words === [] && $note !== '' ? "  # {$note}" : '') . "\n";
        }

        return $rows . "    }\n";
    }

    /** @param Lists $lists */
    public static function streets(array $lists): string
    {
        return '    SUPPORTED_LANGUAGES = ' . self::py($lists['idiomas']) . "\n"
            . "    # Languages whose addresses put the house number after the street name (\"Calle Mayor 12\", \"Via Roma 10\").\n"
            . '    NUMBER_LAST_LANGUAGES = (' . implode(', ', array_map(fn(string $w) => "'{$w}'", $lists['numero_al_final'])) . ")\n\n"
            . self::pyMap('MARKERS', $lists['calle'])
            . "    # German compounds glue the street type onto the name (\"Hauptstraße\"), so these match as word endings.\n"
            . self::pyMap('SUFFIXES', $lists['sufijos_de_calle'])
            . "    # Street words that are also the usual abbreviation opening a name (\"Dr.\" doctor, \"St.\" saint): they only\n"
            . "    # make a street when the line has a digit or they are not its first word.\n"
            . self::pyMap('NAME_ABBREVIATIONS', $lists['abreviaturas_de_nombre']);
    }

    /** @param Lists $lists */
    public static function detection(array $lists): string
    {
        return self::pyMap('DETECTION_MARKERS', $lists['deteccion'], 'no words of its own: detected by the street suffixes only');
    }

    /** @param Lists $lists */
    public static function entities(array $lists): string
    {
        return self::pyMap('ENTITY_TYPE_MARKERS', $lists['empresa']);
    }
}

<?php

namespace PhoneDirectory\Parser;

/**
 * The text of the generated word-list regions in the Java parser, from the lists of data/palabras.json
 * (see WordListSync).
 *
 * @phpstan-import-type Lists from WordListSync
 */
final class JavaWordLists
{
    /** @param list<string> $words */
    private static function java(array $words): string
    {
        return 'List.of(' . implode(', ', array_map(fn(string $w) => '"' . addcslashes($w, '"\\') . '"', $words)) . ')';
    }

    /** @param array<string, list<string>> $byLanguage */
    private static function javaMap(string $declaration, array $byLanguage, string $note = ''): string
    {
        $rows = [];
        $last = array_key_last($byLanguage);
        foreach ($byLanguage as $language => $words) {
            $rows[] = "        \"{$language}\", " . self::java($words) . ($language === $last ? '' : ',')
                . ($words === [] && $note !== '' ? " // {$note}" : '');
        }

        return "    {$declaration} = Map.of(\n" . implode("\n", $rows) . "\n    );\n";
    }

    /** @param Lists $lists */
    public static function streets(array $lists): string
    {
        $set = 'Set.of(' . implode(', ', array_map(fn(string $w) => "\"{$w}\"", $lists['numero_al_final'])) . ')';

        return '    static final List<String> SUPPORTED_LANGUAGES = ' . self::java($lists['idiomas']) . ";\n"
            . "    // Languages that write the house number after the street (\"Calle Mayor 12\", \"Via Roma 10\").\n"
            . "    static final Set<String> NUMBER_LAST_LANGUAGES = {$set};\n\n"
            . self::javaMap('private static final Map<String, List<String>> MARKERS', $lists['calle'])
            . "    // German compounds glue the street type onto the name (\"Hauptstraße\"), so these match as word endings.\n"
            . self::javaMap('static final Map<String, List<String>> SUFFIXES', $lists['sufijos_de_calle'])
            . "    // Street words that are also the usual abbreviation opening a name (\"Dr.\" doctor, \"St.\" saint): they only\n"
            . "    // make a street when the line has a digit or they are not its first word.\n"
            . self::javaMap('private static final Map<String, List<String>> NAME_ABBREVIATIONS', $lists['abreviaturas_de_nombre']);
    }

    /** @param Lists $lists */
    public static function detection(array $lists): string
    {
        return self::javaMap('private static final Map<String, List<String>> DETECTION_MARKERS', $lists['deteccion'], 'no words of its own: detected by the street suffixes only');
    }

    /** @param Lists $lists */
    public static function entities(array $lists): string
    {
        return self::javaMap('private static final Map<String, List<String>> ENTITY_TYPE_MARKERS', $lists['empresa']);
    }
}

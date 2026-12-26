<?php

namespace PhoneDirectory;

/** El texto como lo compara RecordLinker: sin tildes, mayúsculas ni signos, y la calle con sus abreviaturas. */
final class LinkText
{
    private const STREET_ABBREVIATIONS = [
        'street' => 'st', 'road' => 'rd', 'drive' => 'dr', 'lane' => 'ln',
        'boulevard' => 'blvd', 'circle' => 'cir', 'calle' => 'c', 'cl' => 'c',
        'avenida' => 'av', 'avenue' => 'av', 'ave' => 'av', 'avda' => 'av',
        'plaza' => 'pza', 'piazza' => 'pza', 'place' => 'pza', 'pl' => 'pza',
        'rua' => 'r', 'bd' => 'blvd', 'v' => 'via', 'strasse' => 'str',
    ];

    public static function normalize(?string $text): string
    {
        return preg_replace('/[^a-z0-9]/', '', TextFolding::fold($text ?? '')) ?? '';
    }

    /** Only the digits of a phone number, so "555-1234" and "555 1234" compare equal; '' when there is none. */
    public static function phone(?string $phone): string
    {
        return preg_replace('/\D/', '', $phone ?? '') ?? '';
    }

    /**
     * street() as it is stored to tell whether two entries share an address; '' when no Latin letter is left, since
     * a bare house number is not an address. If STREET_ABBREVIATIONS changes, the stored keys have to be rebuilt.
     */
    public static function streetKey(string $street): string
    {
        // «n.º 3», «núm. 3» y «de la» no cambian de qué casa se habla. Aquí, y no en street(): el cruce de guías no cambia.
        $key = preg_replace('/\b(?:n|no|nr|num|numero)\s?(?=\d)|\b(?:de|del|la|las|los|da|das|do|dos|du|des)\b\s*/', '', self::street($street)) ?? '';
        $key = trim($key);

        return preg_match('/[a-z]/', $key) === 1 ? $key : '';
    }

    public static function street(string $street): string
    {
        // «P.za» es una sola palabra, y «Hauptstraße» termina en la misma que «Hauptstr.».
        $text = preg_replace(['/\bp\.\s?za\b/', '/(?<=[a-z])strasse\b/'], ['pza', 'str'], TextFolding::lowerWithoutMarks($street)) ?? '';
        $words = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(fn($w) => self::STREET_ABBREVIATIONS[$w] ?? $w, $words));
    }
}

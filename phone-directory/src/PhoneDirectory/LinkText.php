<?php

namespace PhoneDirectory;

/** El texto como lo compara RecordLinker: sin tildes, mayúsculas ni signos, y la calle con sus abreviaturas. */
final class LinkText
{
    private const STREET_ABBREVIATIONS = [
        'street' => 'st', 'avenue' => 'ave', 'road' => 'rd', 'drive' => 'dr', 'lane' => 'ln',
        'boulevard' => 'blvd', 'circle' => 'cir', 'avenida' => 'av', 'calle' => 'c',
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

    public static function street(string $street): string
    {
        $words = preg_split('/[^a-z0-9]+/', TextFolding::lowerWithoutMarks($street), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(fn($w) => self::STREET_ABBREVIATIONS[$w] ?? $w, $words));
    }
}

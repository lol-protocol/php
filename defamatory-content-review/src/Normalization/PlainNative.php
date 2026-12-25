<?php

namespace DefamatoryContentReview\Normalization;

/**
 * Lo mismo que PlainLatin, para el ruso, el ucraniano, el búlgaro y el griego: un término hecho solo de las letras con
 * que esos idiomas se escriben (y espacios o guiones) no trae ningún truco que `EvasionCleaner` deba deshacer. Vale
 * solo en ellos: en un idioma de alfabeto latino, «рота» puede ser «pota» disfrazada. `PlainNativeTest` comprueba
 * cada letra contra el camino largo. Colaborador de EvasionCleaner.
 */
final class PlainNative
{
    public const CYRILLIC = 'АБВГДЕЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯабвгдежзийклмнопрстуфхцчшщъыьэюяЁёІіЇїЄєҐґ';
    public const GREEK = 'ΑΒΓΔΕΖΗΘΙΚΛΜΝΞΟΠΡΣΤΥΦΧΨΩΆΈΉΊΌΎΏΪΫΐΰαβγδεζηθικλμνξοπρςστυφχψωϊϋάέήίόύώ';

    private const SCRIPTS = ['rus' => self::CYRILLIC, 'ukr' => self::CYRILLIC, 'bul' => self::CYRILLIC, 'ell' => self::GREEK];

    public static function matches(string $text, string $language): bool
    {
        $letters = self::lettersOf($language);

        return $letters !== '' && preg_match('/^[' . $letters . ' \-]+$/Du', $text) === 1;
    }

    /** Las letras de la escritura propia del idioma; vacío si no es uno de estos. */
    public static function lettersOf(string $language): string
    {
        return self::SCRIPTS[$language] ?? '';
    }
}

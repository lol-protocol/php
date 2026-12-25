<?php

namespace PhoneDirectory\Parser;

/**
 * Los formatos de teléfono propios de cada idioma, que PhonePattern::regexFor() suma a los formatos base. Solo datos:
 * van por idioma porque los más sueltos leerían un número de casa como parte de un teléfono en la guía de otro idioma.
 */
final class PhoneFormats
{
    public const BY_LANGUAGE = [
        'fr' => [
            // 01 42 68 53 00, 01.42.68.53.00, +33 1 42 68 53 00
            '(?:\+33[ .]?[1-9]|0[1-9])(?:[ .]?\d{2}){4}',
            // Passy 12-34, Port-Royal 12-34: a named exchange, only as the whole line or field and without a street word,
            // because "Avenue Foch 12-14" has the same shape
            '^(?!(?i:rue|avenue|allée|place|boulevard|cours|square|quai|villa|cité|résidence|appt|appartement|bât|bâtiment|lot|porte|escalier)\b)[A-ZÀ-ÖØ-Þ][^\W\d_]{2,}(?:[ -][A-ZÀ-ÖØ-Þ][^\W\d_]{2,})?[ ]\d{2}-\d{2}$',
        ],
        // 030 123456, (089) 654321, 0711/12345, 030 12345-67, +49 30 123456, (030) 12 34 56
        'de' => ['(?:\+49[ ]?[1-9]\d{1,3}|\(0\d{2,4}\)|0\d{2,4})[ \/-]?(?:\d{3,8}|\d{2}(?:[ ]\d{2}){2,3})(?:-\d{1,4})?'],
        // 06 1234567, 02/12345678, +39 06 1234567
        'it' => ['(?:\+39[ ]?)?0\d{1,3}[ \/-]?\d{4,8}'],
        // 21 342 0000, 21 342 00 00, 213 420 000, +351 21 342 0000
        'pt' => ['(?:\+351[ ]?)?(?:[2-9]\d[ ]\d{3}[ ]\d{4}|[2-9]\d[ ]\d{3}[ ]\d{2}[ ]\d{2}|[2-9]\d{2}[ ]\d{3}[ ]\d{3})'],
        // Spain: 91 234 56 78, 912 345 678; Chile and others: 2-345-678, 2-555-1212, (2) 345 6789
        'es' => [
            '(?:\+34[ ]?)?[6-9]\d[ ]\d{3}(?:[ ]\d{2}){2}',
            '(?:\(\d{1,3}\)[ ]?|\d{1,3}[ -])\d{3}[ -]\d{3,4}',
        ],
    ];
}

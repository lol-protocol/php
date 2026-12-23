<?php

declare(strict_types=1);

namespace PersonasEspeciales;

/**
 * Las letras latinas con tilde, diéresis, carón u otra marca, a su letra base: «š» es «s» y «ễ» es «e».
 *
 * Son todas las minúsculas que Unicode descompone en una letra latina y sus marcas, para que un apellido dé lo
 * mismo escrito con la letra precompuesta que con la marca aparte. La tabla va aquí para no exigir la extensión
 * intl. Las letras que Unicode no descompone (ø, ł, đ, æ) se quedan como están: igualarlas a otra es una regla de
 * cada idioma.
 *
 * @internal
 */
final class LetrasLatinas
{
    private const CON_MARCA = [
        'a' => 'àáâãäåāăąǎǟǡǻȁȃȧḁạảấầẩẫậắằẳẵặ',
        'b' => 'ḃḅḇ',
        'c' => 'çćĉċčḉ',
        'd' => 'ďḋḍḏḑḓ',
        'e' => 'èéêëēĕėęěȅȇȩḕḗḙḛḝẹẻẽếềểễệ',
        'f' => 'ḟ',
        'g' => 'ĝğġģǧǵḡ',
        'h' => 'ĥȟḣḥḧḩḫẖ',
        'i' => 'ìíîïĩīĭįǐȉȋḭḯỉị',
        'j' => 'ĵǰ',
        'k' => 'ķǩḱḳḵ',
        'l' => 'ĺļľḷḹḻḽ',
        'm' => 'ḿṁṃ',
        'n' => 'ñńņňǹṅṇṉṋ',
        'o' => 'òóôõöōŏőơǒǫǭȍȏȫȭȯȱṍṏṑṓọỏốồổỗộớờởỡợ',
        'p' => 'ṕṗ',
        'r' => 'ŕŗřȑȓṙṛṝṟ',
        's' => 'śŝşšșṡṣṥṧṩ',
        't' => 'ţťțṫṭṯṱẗ',
        'u' => 'ùúûüũūŭůűųưǔǖǘǚǜȕȗṳṵṷṹṻụủứừửữự',
        'v' => 'ṽṿ',
        'w' => 'ŵẁẃẅẇẉẘ',
        'x' => 'ẋẍ',
        'y' => 'ýÿŷȳẏẙỳỵỷỹ',
        'z' => 'źżžẑẓẕ',
        'æ' => 'ǣǽ',
        'ø' => 'ǿ',
        'ſ' => 'ẛ',
        'ʒ' => 'ǯ',
    ];

    /** @var array<string, string> cada letra con marca, a su base; se arma una vez */
    private static array $bases = [];

    /** Un texto en minúsculas, con cada letra latina precompuesta cambiada por su base. */
    public static function sinMarcas(string $texto): string
    {
        if (self::$bases === []) {
            foreach (self::CON_MARCA as $base => $letras) {
                self::$bases += array_fill_keys(mb_str_split($letras, 1, 'UTF-8'), $base);
            }
        }

        return strtr($texto, self::$bases);
    }
}

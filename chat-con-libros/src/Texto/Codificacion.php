<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/**
 * Adivina en qué codificación está un texto que no es UTF-8: las de los .txt viejos en ruso, chino y japonés, o
 * Windows-1252 (que cubre Latin-1) para los demás idiomas. Java hace lo mismo (Codificacion.java).
 *
 * Primero mira si los bytes altos van de tres en tres o más: en una lengua latina una letra con acento va casi siempre entre
 * letras comunes. Si van seguidos, lee el texto con cada candidata y se queda con la que da más letras corrientes de su idioma;
 * si ninguna da bastantes, es Windows-1252.
 */
final class Codificacion
{
    /** Lo que más se repite en cada escritura. Con la codificación equivocada salen letras raras, o mayúsculas en vez de minúsculas. */
    private const RUSO = 'оеаинтсрвлкм';
    private const CHINO = '的一不了是人我有他在这這个個们們来來说說上大中到之也而其子道时時可得以为為你都对對生过過能没沒好天行见見无無何者如此日';
    private const JAPONES = 'のにはをたがでてとしれさいるなかられもっう';

    /**
     * Codificación → las letras corrientes de lo que se escribe con ella y qué parte, en %, de sus caracteres (los que no son
     * ASCII) suelen ser: 65 en ruso, pero en chino, que tiene miles de caracteres, muchos menos. A igual puntaje gana la primera.
     */
    private const CANDIDATAS = [
        'Windows-1251' => [self::RUSO, 65],
        'KOI8-R' => [self::RUSO, 65],
        'CP866' => [self::RUSO, 65],
        'GB18030' => [self::CHINO, 25],
        'CP950' => [self::CHINO, 25],
        'SJIS-win' => [self::JAPONES, 40],
        'EUC-JP' => [self::JAPONES, 40],
    ];

    /** Cuántos bytes del principio se miran. */
    private const MUESTRA = 200000;

    /** Qué parte de lo esperado tiene que haber, como poco, para dar por buena una candidata. */
    private const MINIMO = 0.5;

    /** Un carácter de varios bytes en UTF-8 válido. */
    private const UTF8 = '[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEC\xEE\xEF][\x80-\xBF]{2}|\xED[\x80-\x9F][\x80-\xBF]|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2}';

    /** Cuántos caracteres de varios bytes bien escritos tiene que haber por cada tramo dañado para tomar el texto por UTF-8. */
    private const SANOS_POR_DANIO = 10;

    /** El texto, ya como UTF-8, de unos bytes que no lo son del todo: UTF-8 con algo dañado, o la codificación de detectar(). */
    public static function leer(string $bytes): string
    {
        return self::repararUtf8($bytes) ?? mb_convert_encoding($bytes, 'UTF-8', self::detectar($bytes));
    }

    /** Un texto en UTF-8 con unos pocos bytes dañados (o cortado al final), con «\u{FFFD}» en su lugar; null si no parece UTF-8. */
    private static function repararUtf8(string $bytes): ?string
    {
        $sanos = (int) preg_match_all('/' . self::UTF8 . '/', $bytes);
        $reparado = preg_replace('/(?:' . self::UTF8 . ')(*SKIP)(*FAIL)|(?:(?!' . self::UTF8 . ')[\x80-\xFF])+/', "\u{FFFD}", $bytes, -1, $danios);
        return $reparado !== null && $sanos >= $danios * self::SANOS_POR_DANIO ? $reparado : null;
    }

    /**
     * «UTF-16LE» o «UTF-16BE» si el texto está en UTF-16 sin su marca inicial; null si no. Se nota en que los espacios y las letras
     * latinas traen un byte nulo, siempre del mismo lado, y un texto en otra codificación no trae ninguno.
     */
    public static function utf16SinMarca(string $bytes): ?string
    {
        $muestra = substr($bytes, 0, 4000);
        if (!str_contains($muestra, "\0")) {
            return null;
        }
        $nulos = [0, 0]; // en las posiciones pares y en las impares
        foreach (str_split($muestra) as $i => $byte) {
            $nulos[$i % 2] += $byte === "\0" ? 1 : 0;
        }
        // Al menos uno de cada veinte caracteres, y casi ninguno del otro lado.
        if (max($nulos) * 40 < strlen($muestra) || min($nulos) * 10 > max($nulos)) {
            return null;
        }
        return $nulos[1] > $nulos[0] ? 'UTF-16LE' : 'UTF-16BE';
    }

    /**
     * Qué formato que no es texto dicen los primeros bytes de un archivo («un PDF»); null si ninguno conocido. Sin esto, se leía
     * como un libro en Windows-1252 y citaba basura. Java: Codificacion.formatoAjeno.
     */
    public static function formatoAjeno(string $inicio): ?string
    {
        return match (true) {
            str_starts_with($inicio, '%PDF-') => 'un PDF',
            str_starts_with($inicio, "PK\x03\x04") => 'un zip (un Word o un EPUB sin su extensión)',
            self::esOfficeAntiguo($inicio) => 'un documento antiguo de Office',
            str_starts_with($inicio, '{\rtf') => 'un RTF',
            default => null,
        };
    }

    /** Si unos primeros bytes son los de un documento de Office de antes de 2007, o de uno nuevo con contraseña. */
    public static function esOfficeAntiguo(string $inicio): bool
    {
        return str_starts_with($inicio, "\xD0\xCF\x11\xE0");
    }

    /** Los bytes del comienzo de un archivo que bastan para formatoAjeno y esOfficeAntiguo; vacío si no se puede leer. */
    public static function primerosBytes(string $ruta): string
    {
        return is_file($ruta) ? (string) @file_get_contents($ruta, false, null, 0, 8) : '';
    }

    /** La codificación más probable de un texto que no es UTF-8 ni UTF-16; Windows-1252 si ninguna otra se distingue. */
    public static function detectar(string $bytes): string
    {
        $muestra = substr($bytes, 0, self::MUESTRA);
        $altos = (int) preg_match_all('/[\x80-\xFF]/', $muestra);
        preg_match_all('/[\x80-\xFF]{3,}/', $muestra, $corridas);
        $seguidos = strlen(implode('', $corridas[0]));
        if ($seguidos * 2 <= $altos) {
            return 'Windows-1252';
        }
        $elegida = 'Windows-1252';
        $mejor = self::MINIMO;
        foreach (self::CANDIDATAS as $codificacion => [$corrientes, $esperado]) {
            $texto = mb_convert_encoding($muestra, 'UTF-8', $codificacion);
            $total = (int) preg_match_all('/[^\x00-\x7F]/u', $texto);
            $puntaje = $total === 0 ? 0.0 : (int) preg_match_all("/[$corrientes]/u", $texto) * 100 / ($total * $esperado);
            if ($puntaje > $mejor) {
                [$elegida, $mejor] = [$codificacion, $puntaje];
            }
        }
        return $elegida;
    }
}

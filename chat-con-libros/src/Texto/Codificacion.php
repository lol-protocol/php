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

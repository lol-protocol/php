<?php
declare(strict_types=1);

namespace ChatLibros\Estilo;

/** Los pronombres pegados al verbo del español antiguo («díjole», «llegóse»), separados como hoy. */
final class Enclitico
{
    /** Pretéritos irregulares que solo llevan acento escrito por el pronombre pegado («díjole»). */
    private const IRREGULARES = ['dijo', 'hizo', 'puso', 'tuvo', 'trajo', 'quiso', 'vino', 'pudo', 'supo', 'anduvo', 'estuvo', 'avino', 'sucedió',
        'dijeron', 'hicieron', 'pusieron', 'tuvieron', 'trajeron', 'quisieron', 'vinieron', 'pudieron', 'supieron'];

    /** Imperativos de verbos en -iar que se siguen escribiendo con pronombre pegado («envíanos», «desvíate»). */
    private const IMPERATIVOS_EN_IAR = ['envía', 'desvía', 'confía', 'guía', 'fía', 'cría', 'espía', 'varía', 'lía'];

    /** Formas que terminan como un verbo con pronombre pegado pero no lo son (un nombre propio). */
    private const NO_ENCLITICOS = ['euríalo'];

    /**
     * «díjole» → «le dijo», «llegóse» → «se llegó», «seguíale» → «le seguía». Solo verbos en
     * pretérito o imperfecto: son los que llevan pronombre pegado en el español antiguo y ya no en el
     * de hoy. Los gerundios e infinitivos con pronombre («diciéndole») se dejan igual.
     */
    public static function separar(string $w): ?string
    {
        if (!preg_match('/^(?<verbo>\p{L}{3,}?)(?<pron>les|los|las|nos|le|la|lo|se|me|te)$/u', $w, $m)
            || in_array($w, self::NO_ENCLITICOS, true)
            || in_array($m['verbo'], self::IMPERATIVOS_EN_IAR, true)) {
            return null;
        }
        $v = $m['verbo'];
        $sin = strtr($v, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        if (preg_match('/[^i]ó$|ió$/u', $v) || in_array($v, ['dio', 'vio'], true)) {
            $verbo = $v;                                        // preguntóle, volvióse, diole
        } elseif (in_array($sin, self::IRREGULARES, true) && $sin !== $v) {
            $verbo = $sin;                                      // díjole → dijo, pusiéronle → pusieron
        } elseif (preg_match('/ába$|ában$/u', $v)) {
            $verbo = $sin;                                      // mirábale → miraba
        } elseif (preg_match('/(?:[^aeiou]|(?<=g)u)ían?$/u', $v) && mb_strlen($v) > 4) {
            $verbo = $v;                                        // seguíale → seguía
        } else {
            return null;
        }
        return "{$m['pron']} $verbo";
    }
}

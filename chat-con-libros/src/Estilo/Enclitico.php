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
    public static function separar(string $palabra): ?string
    {
        if (!preg_match('/^(?<verbo>\p{L}{3,}?)(?<pron>les|los|las|nos|le|la|lo|se|me|te)$/u', $palabra, $m)
            || in_array($palabra, self::NO_ENCLITICOS, true)
            || in_array($m['verbo'], self::IMPERATIVOS_EN_IAR, true)) {
            return null;
        }
        $escrito = $m['verbo'];
        $sinTilde = strtr($escrito, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        if (preg_match('/[^i]ó$|ió$/u', $escrito) || in_array($escrito, ['dio', 'vio'], true)) {
            $verbo = $escrito;                                        // preguntóle, volvióse, diole
        } elseif (in_array($sinTilde, self::IRREGULARES, true) && $sinTilde !== $escrito) {
            $verbo = $sinTilde;                                      // díjole → dijo, pusiéronle → pusieron
        } elseif (preg_match('/ába$|ában$/u', $escrito)) {
            $verbo = $sinTilde;                                      // mirábale → miraba
        } elseif (preg_match('/(?:[^aeiou]|(?<=g)u)ían?$/u', $escrito) && mb_strlen($escrito) > 4) {
            $verbo = $escrito;                                        // seguíale → seguía
        } else {
            return null;
        }
        return "{$m['pron']} $verbo";
    }
}

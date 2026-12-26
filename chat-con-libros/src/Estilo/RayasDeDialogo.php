<?php
declare(strict_types=1);

namespace ChatLibros\Estilo;

use ChatLibros\Texto\Mayusculas;

/** El diálogo con rayas del español antiguo, a la forma de hoy: quien habla, el verbo y lo dicho entre comillas. */
final class RayasDeDialogo
{
    private const VERBOS_DECIR = '(?:dijo|respondió|replicó|preguntó|añadió|contestó|prosiguió|decía|respondía|replicaba|preguntaba|volvió a decir)(?: (?:a esto|entonces|luego|a esta sazón))?';

    /**
     * «— Yo no lo sé —respondió Sancho— que lo veremos.» → «Sancho respondió: «Yo no lo sé, que lo
     * veremos.»». Si la raya no cierra con quien habla, lo que sigue es narración y queda fuera de las comillas.
     */
    public static function aComillas(string $texto): string
    {
        $raya = '[-—–]';
        $quien = '(?:(?:don|doña|el|la) )?(?:[\p{Lu}][\p{L}]+|(?<=el |la )[\p{L}]{4,})'
            . '(?: (?:de la|del|de) [\p{Lu}][\p{L}]+)?(?: [\p{Lu}][\p{L}]+)?(?!\p{L})';
        $re = '/^' . $raya . '\s*(?<habla>.+?)\s*' . $raya . '\s*(?<verbo>' . self::VERBOS_DECIR . ')\s+'
            . '(?<quien>' . $quien . ')\s*(?<cierre>' . $raya . ')?\s*(?<sep>[.,;:]?)\s*(?<resto>.*)$/u';
        if (!preg_match($re, trim($texto), $m)) {
            return $texto;
        }
        $habla = (string) preg_replace('/^[«\s]+|[»,\s]+$/u', '', $m['habla']);
        $resto = trim($m['resto']);
        // Con raya de cierre o con coma, lo que sigue es la misma persona hablando.
        if ($resto !== '' && ($m['cierre'] !== '' || $m['sep'] === ',')) {
            $habla .= self::union($habla, $m['sep']) . $resto;
            $resto = '';
        }
        $salida = Mayusculas::inicial($m['quien']) . " {$m['verbo']}: «{$habla}»";
        return $resto === '' ? $salida : "$salida $resto";
    }

    /** Lo que une las dos mitades de lo que se dice: si la primera ya cierra con su signo («¿Vienes?»), no se le suma otro. */
    private static function union(string $habla, string $separador): string
    {
        $cierra = preg_match('/[.?!…]$/Du', $habla) === 1;
        return match (true) {
            $cierra && ($separador !== ',' || str_ends_with($habla, '.')) => ' ',
            $separador === '.' => '. ',
            default => ', ',
        };
    }
}

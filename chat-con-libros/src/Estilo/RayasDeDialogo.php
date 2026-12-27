<?php
declare(strict_types=1);

namespace ChatLibros\Estilo;

use ChatLibros\Texto\Lineas;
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
        $habla = Lineas::sinPausaFinal($m['habla']);
        // Las comillas se quitan solo si encierran todo lo dicho: en «Es un «no»» son de una palabra.
        $habla = preg_replace('/^«([^«»]*)»?$/Du', '$1', $habla) ?? $habla;
        $resto = preg_replace('/^[-—–]\s*/u', '', trim($m['resto']), 1, $abreOtra) ?? '';
        // Con raya de cierre, con coma o con otra raya («dijo Ana. —Y tú»), lo que sigue es la misma persona hablando.
        if ($resto !== '' && ($m['cierre'] !== '' || $m['sep'] === ',' || $abreOtra > 0)) {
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

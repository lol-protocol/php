<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Las fechas que dicen las fuentes, reducidas a la forma que guardan los perfiles. */
final class Fechas
{
    /**
     * «1850-03-02» tal cual; «1850-03-00» da «1850-03»; «1850-00-00» y «1850» dan «1850». Una fecha desconocida
     * («0000», «0000-00-00»), con mes o día imposibles («1850-13-45», «1850-02-30», «1851-02-29») o que no empieza por un año de cuatro cifras justas («12345» no es el año 1234)
     * da null: una fecha de muerte de relleno no prueba que la persona haya muerto, y de una persona que puede estar
     * viva no se guardan fechas, lugares ni parientes (ver {@see Perfil}).
     */
    public static function normalizar(?string $texto): ?string
    {
        if ($texto === null || preg_match('/^(\d{4})(?!\d)(?:-(\d{2})(?!\d)(?:-(\d{2})(?!\d))?)?/', trim($texto), $m) !== 1 || $m[1] === '0000') {
            return null;
        }
        $mes = $m[2] ?? '00';
        $dia = $m[3] ?? '00';
        if ((int) $mes > 12 || (int) $dia > 31 || ($mes !== '00' && $dia !== '00' && !checkdate((int) $mes, (int) $dia, (int) $m[1]))) {
            return null;
        }
        return match (true) {
            $mes !== '00' && $dia !== '00' => "$m[1]-$mes-$dia",
            $mes !== '00' => "$m[1]-$mes",
            default => $m[1],
        };
    }
}

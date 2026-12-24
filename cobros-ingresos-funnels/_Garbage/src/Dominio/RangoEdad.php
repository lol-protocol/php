<?php

declare(strict_types=1);

namespace App\Dominio;

/** Un metodo de RangoEdad: el tramo de edad, en SQL. */
trait RetiradoDeRangoEdad
{
    /**
     * @deprecated Desde la migracion 021 (2026-11) no hay columna fecha_nacimiento: la segmentacion y el funnel agrupan por
     *             la columna rango_de_edad. Se conserva porque RangoEdadTest la compara con deFecha(), y como referencia.
     *
     * $columna es siempre una columna fija del codigo (ej. 'c.fecha_nacimiento'), nunca entrada de usuario. */
    public static function expresionSql(string $columna): string
    {
        $edad = "date_part('year', age({$columna}))";

        return "CASE
                WHEN {$columna} > CURRENT_DATE THEN 'Fecha inválida'
                WHEN {$edad} < 18 THEN 'Menor de 18'
                WHEN {$edad} < 25 THEN '18-24'
                WHEN {$edad} < 35 THEN '25-34'
                WHEN {$edad} < 45 THEN '35-44'
                WHEN {$edad} < 55 THEN '45-54'
                WHEN {$edad} < 65 THEN '55-64'
                ELSE '65+'
             END";
    }
}

<?php

declare(strict_types=1);

namespace App\Dominio;

use DateTimeImmutable;

/** Los chequeos de una fecha Y-m-d que llega de un formulario. */
final class ValidacionDeFechas
{
    /**
     * true si $fecha es una fecha real en formato Y-m-d (rechaza "2026-02-30", texto suelto, etc.). El anio 0000
     * tambien se rechaza: PHP lo da por bueno, pero PostgreSQL no lo tiene y la consulta terminaba en un 500.
     */
    public static function fechaEsValida(string $fecha): bool
    {
        $leida = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);

        return $leida !== false && $leida->format('Y-m-d') === $fecha && $fecha >= '0001-01-01';
    }

    /**
     * true si $fecha (Y-m-d, ya validada) no es posterior a $hoy. Un solo lugar para "no puede ser futura": nacimientos,
     * pagos y devoluciones lo usaban cada uno por su lado. Sin $hoy se usa el dia real.
     */
    public static function fechaNoEsFutura(string $fecha, ?string $hoy = null): bool
    {
        return $fecha <= ($hoy ?? date('Y-m-d'));
    }
}

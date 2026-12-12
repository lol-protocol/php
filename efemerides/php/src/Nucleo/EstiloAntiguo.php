<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use InvalidArgumentException;

/**
 * El año de «estilo antiguo»: en varios lugares el año empezaba el 25 de marzo (Inglaterra y sus colonias hasta 1751, Escocia
 * hasta 1599), así que de enero al 24 de marzo se seguía en el año anterior y los documentos anotaban una doble fecha («1731/32»).
 */
final class EstiloAntiguo
{
    /** El año de «estilo antiguo» solo existe desde el año 1 d. C.; el mes y el día, como en validarFecha (que no mira si existe). */
    private static function comprobarFecha(int $anio, int $mes, int $dia): void
    {
        if ($anio < 1) {
            throw new InvalidArgumentException("el año de estilo antiguo solo existe desde el año 1 d. C., no $anio");
        }
        Validacion::comprobarMes($mes);
        Validacion::comprobarDiaDelMes($dia);
    }

    private static function antesDel25DeMarzo(int $mes, int $dia): bool
    {
        return $mes < 3 || ($mes === 3 && $dia < 25);
    }

    /**
     * El año moderno de una fecha escrita en «estilo antiguo», con el año empezando el 25 de marzo: el 1 de febrero de «1731»
     * es, para el calendario de hoy, el 1 de febrero de 1732. Del 25 de marzo al 31 de diciembre, el año es el mismo.
     */
    public static function anioDeEstiloAntiguo(int $anio, int $mes, int $dia): int
    {
        self::comprobarFecha($anio, $mes, $dia);
        return self::antesDel25DeMarzo($mes, $dia) ? $anio + 1 : $anio;
    }

    /**
     * La doble fecha con que se anotaban los días de enero al 24 de marzo («1731/32»), o null si la fecha no la lleva. Solo
     * tiene sentido para fechas del calendario juliano escritas en un lugar donde el año empezaba el 25 de marzo.
     */
    public static function dobleFecha(int $anio, int $mes, int $dia): ?string
    {
        self::comprobarFecha($anio, $mes, $dia);
        if (!self::antesDel25DeMarzo($mes, $dia)) {
            return null;
        }
        $siguiente = $anio + 1;
        $sufijo = $siguiente % 100 === 0 ? (string) $siguiente : substr('0' . ((($siguiente % 100) + 100) % 100), -2);
        return $anio . '/' . $sufijo;
    }
}

<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use InvalidArgumentException;

/** Las comprobaciones de entrada del núcleo: todas lanzan InvalidArgumentException con un mensaje que dice qué se esperaba. */
final class Validacion
{
    public static function comprobarFinito(float $valor, string $nombre): void
    {
        if (!is_finite($valor)) {
            throw new InvalidArgumentException("$nombre debe ser un número finito");
        }
    }

    public static function comprobarCalendario(string $calendario): void
    {
        if (!in_array($calendario, Constantes::CALENDARIOS, true)) {
            throw new InvalidArgumentException("calendario debe ser 'juliano' o 'gregoriano', no '$calendario'");
        }
    }

    public static function comprobarSistema(string $sistema): void
    {
        if (!in_array($sistema, Constantes::SISTEMAS, true)) {
            throw new InvalidArgumentException("sistema debe ser 'tropical' o 'sideral', no '$sistema'");
        }
    }

    public static function comprobarMes(int $mes): void
    {
        if ($mes < 1 || $mes > 12) {
            throw new InvalidArgumentException("mes debe estar entre 1 y 12, no $mes");
        }
    }

    public static function comprobarDiaDelMes(int $dia): void
    {
        if ($dia < 1 || $dia > 31) {
            throw new InvalidArgumentException("dia debe estar entre 1 y 31, no $dia");
        }
    }
}

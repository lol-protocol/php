<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/** Constantes del cálculo, las mismas que js/nucleo/constantes.js. */
final class Constantes
{
    public const ANIO_MINIMO = -3000;
    public const ANIO_MAXIMO = 3000;
    public const CALENDARIOS = ['juliano', 'gregoriano'];
    public const SISTEMAS = ['tropical', 'sideral'];
    /** Los siete planetas (los cuerpos sin el Sol ni la Luna), en el orden en que se calculan. */
    public const PLANETAS = ['mercurio', 'venus', 'marte', 'jupiter', 'saturno', 'urano', 'neptuno'];
    /** El día juliano de 1582-10-15 (gregoriano): el primer día de la reforma. */
    public const JD_REFORMA = 2299160.5;
    public const RADIANES_POR_GRADO = M_PI / 180;
    /** El día juliano de las 12 h TT del 1 de enero de 2000. */
    public const J2000 = 2451545.0;
    public const DIAS_POR_SIGLO = 36525.0;
}

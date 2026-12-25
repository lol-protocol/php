<?php

declare(strict_types=1);

namespace Efemerides;

use Efemerides\Nucleo\Angulos;
use Efemerides\Nucleo\Calendario;
use Efemerides\Nucleo\Constantes;
use Efemerides\Nucleo\Eclipses;
use Efemerides\Nucleo\Estaciones;
use Efemerides\Nucleo\EstiloAntiguo;
use Efemerides\Nucleo\Luna;
use Efemerides\Nucleo\LunasCercanas;
use Efemerides\Nucleo\Modelo;
use Efemerides\Nucleo\Movimiento;
use Efemerides\Nucleo\Posiciones;
use Efemerides\Nucleo\PosicionesDeUnaFecha;
use Efemerides\Nucleo\Tiempo;
use Efemerides\Nucleo\Zodiaco;

require_once __DIR__ . '/Nucleo/Constantes.php';
require_once __DIR__ . '/Nucleo/Modelo.php';
require_once __DIR__ . '/Nucleo/Matematicas.php';
require_once __DIR__ . '/Nucleo/Validacion.php';
require_once __DIR__ . '/Nucleo/Calendario.php';
require_once __DIR__ . '/Nucleo/Tiempo.php';
require_once __DIR__ . '/Nucleo/Planetas.php';
require_once __DIR__ . '/Nucleo/Luna.php';
require_once __DIR__ . '/Nucleo/Zodiaco.php';
require_once __DIR__ . '/Nucleo/EstiloAntiguo.php';
require_once __DIR__ . '/Nucleo/Posiciones.php';
require_once __DIR__ . '/Nucleo/PosicionesDeUnaFecha.php';
require_once __DIR__ . '/Nucleo/Movimiento.php';
require_once __DIR__ . '/Nucleo/Busqueda.php';
require_once __DIR__ . '/Nucleo/LunasCercanas.php';
require_once __DIR__ . '/Nucleo/Estaciones.php';
require_once __DIR__ . '/Nucleo/Angulos.php';
require_once __DIR__ . '/Nucleo/Eclipses.php';

/**
 * Port a PHP de js/efemerides.js: dónde estaban el Sol, la Luna y los planetas en una fecha, con un error de una
 * fracción de grado (menos de 1° entre 3000 a. C. y 3000 d. C.; ver el README). Lee datos/estatico/modelo.json, el mismo que usa JS.
 *
 * Esta clase es solo la fachada: cada función delega en la clase de Nucleo/ que la calcula (Calendario, Tiempo, Planetas, Luna,
 * Zodiaco, EstiloAntiguo, Posiciones, PosicionesDeUnaFecha, Movimiento, LunasCercanas, Estaciones, Angulos y Eclipses), igual que js/efemerides.js lo hace con js/nucleo/.
 *
 * Las respuestas coinciden con las de JS: lo comprueba pruebas/ejecutar.php con datos/generado/vectores.json. Ante una entrada
 * no válida lanza InvalidArgumentException (y TypeError si el tipo es otro, con strict_types).
 *
 * Los años son astronómicos (con año 0: 1 a. C. = 0). No es una lectura astrológica: son posiciones astronómicas.
 *
 * Aviso de privacidad: para personas vivas el cálculo se hace en el navegador (js/), sin que la fecha llegue a ningún
 * servidor. Este port es para el lado del servidor: úsalo con fechas de personas fallecidas o con datos ya de la casa,
 * no para recibir fechas de nacimiento de personas vivas.
 */
final class Efemerides
{
    public const ANIO_MINIMO = Constantes::ANIO_MINIMO;
    public const ANIO_MAXIMO = Constantes::ANIO_MAXIMO;
    public const CALENDARIOS = Constantes::CALENDARIOS;
    public const SISTEMAS = Constantes::SISTEMAS;
    /** El día juliano de 1582-10-15 (gregoriano): el primer día de la reforma. */
    public const JD_REFORMA = Constantes::JD_REFORMA;

    /** @return list<string> */
    public static function cuerpos(): array
    {
        return Modelo::cuerpos();
    }

    /** @return list<string> */
    public static function signos(): array
    {
        return Modelo::signos();
    }

    /** @return list<string> */
    public static function fases(): array
    {
        return Modelo::fases();
    }

    public static function version(): string
    {
        return Modelo::version();
    }

    /** Año astronómico desde un año «a. C.» («aC») o «d. C.» («dC»): 1 a. C. es el año 0. */
    public static function anioAstronomico(int $anio, string $era): int
    {
        return Calendario::anioAstronomico($anio, $era);
    }

    /** El día juliano (a las 0 h UT del día dado; con decimales en el día, la hora) de una fecha de un calendario. */
    public static function diaJuliano(int $anio, int $mes, float $dia, string $calendario): float
    {
        return Calendario::diaJuliano($anio, $mes, $dia, $calendario);
    }

    /**
     * La fecha de un día juliano en un calendario: ['anio' => int, 'mes' => int, 'dia' => float] con el día fraccionario.
     *
     * @return array{anio: int, mes: int, dia: float}
     */
    public static function fechaDeDiaJuliano(float $jd, string $calendario): array
    {
        return Calendario::fechaDeDiaJuliano($jd, $calendario);
    }

    /** Comprueba que la fecha existe en ese calendario y cae en el rango de las tablas. Devuelve el día juliano de sus 0 h. */
    public static function validarFecha(int $anio, int $mes, int $dia, string $calendario): float
    {
        return Calendario::validarFecha($anio, $mes, $dia, $calendario);
    }

    /**
     * La misma fecha en el otro calendario (o en el mismo: la devuelve igual).
     *
     * @return array{anio: int, mes: int, dia: int}
     */
    public static function convertirFecha(int $anio, int $mes, int $dia, string $desde, string $hacia): array
    {
        return Calendario::convertirFecha($anio, $mes, $dia, $desde, $hacia);
    }

    /** ΔT = TT − UT en segundos: la parábola de largo plazo de Morrison y Stephenson. */
    public static function deltaT(float $jd): float
    {
        return Tiempo::deltaT($jd);
    }

    /** Distancia entre el equinoccio tropical y el origen sideral (ayanamsa de Lahiri), en grados. */
    public static function ayanamsa(float $jd): float
    {
        return Zodiaco::ayanamsa($jd);
    }

    /**
     * Las longitudes eclípticas tropicales (0 a 360°) del Sol, la Luna y los siete planetas en un día juliano en tiempo universal.
     *
     * @return array<string, float>
     */
    public static function longitudes(float $jdUT): array
    {
        return Posiciones::longitudes($jdUT);
    }

    /**
     * El signo de una longitud tropical, o sideral (Lahiri) si se pide; con el sideral hace falta `$jdUT`.
     *
     * @return array{signo: string, indice: int, grado: float}
     */
    public static function signoDeLongitud(float $longitud, string $sistema = 'tropical', ?float $jdUT = null): array
    {
        return Zodiaco::signoDeLongitud($longitud, $sistema, $jdUT);
    }

    /** La incertidumbre declarada, en grados, de la longitud de un cuerpo en un día juliano. */
    public static function incertidumbre(string $cuerpo, float $jd): float
    {
        return Zodiaco::incertidumbre($cuerpo, $jd);
    }

    /**
     * Qué tan cerca está una longitud del límite de su signo: los grados que le faltan y el signo que hay al otro lado.
     *
     * @return array{margen: float, vecino: string}
     */
    public static function margenDeSigno(float $longitud): array
    {
        return Zodiaco::margenDeSigno($longitud);
    }

    /** El año moderno de una fecha escrita en «estilo antiguo» (el año empezando el 25 de marzo). */
    public static function anioDeEstiloAntiguo(int $anio, int $mes, int $dia): int
    {
        return EstiloAntiguo::anioDeEstiloAntiguo($anio, $mes, $dia);
    }

    /** La doble fecha con que se anotaban los días de enero al 24 de marzo («1731/32»), o null si la fecha no la lleva. */
    public static function dobleFecha(int $anio, int $mes, int $dia): ?string
    {
        return EstiloAntiguo::dobleFecha($anio, $mes, $dia);
    }

    /**
     * La fase de la Luna a partir de las longitudes del Sol y de la Luna.
     *
     * @return array{fase: string, elongacion: float, iluminacion: float}
     */
    public static function faseLunar(float $lonSol, float $lonLuna): array
    {
        return Luna::faseLunar($lonSol, $lonLuna);
    }

    /**
     * Todo para un instante (día juliano en UT): longitud, signo y grado de cada cuerpo, margen al límite y fase de la Luna.
     *
     * @return array{jd: float, sistema: string, cuerpos: array<string, array{longitud: float, signo: string, grado: float, margen_grados: float, signo_vecino: string, incertidumbre_grados: float, dudoso: bool}>, luna: array{fase: string, elongacion: float, iluminacion: float}}
     */
    public static function posiciones(float $jdUT, string $sistema = 'tropical'): array
    {
        return Posiciones::posiciones($jdUT, $sistema);
    }

    /**
     * Las posiciones de una fecha, con hora (el instante) o sin ella (el día entero y sus signos posibles). Las opciones
     * («hora», «zona», «sistema», «anioDesdeMarzo») se explican en Nucleo/PosicionesDeUnaFecha.php.
     *
     * @param array{hora?: float|int|null, zona?: float|int, sistema?: string, anioDesdeMarzo?: mixed} $opciones
     * @return array<string, mixed>
     */
    public static function posicionesDeUnaFecha(int $anio, int $mes, int $dia, string $calendario, array $opciones = []): array
    {
        return PosicionesDeUnaFecha::posicionesDeUnaFecha($anio, $mes, $dia, $calendario, $opciones);
    }

    /**
     * Hacia dónde se mueve cada cuerpo: «directo», «retrogrado» o «estacionario» (cambia de sentido en un día o menos).
     *
     * @return array<string, array{velocidad: float, estado: string}>
     */
    public static function movimientos(float $jdUT): array
    {
        return Movimiento::movimientos($jdUT);
    }

    /**
     * La luna nueva y la luna llena anteriores y siguientes a un instante (null la que cae fuera del rango).
     *
     * @return array<string, array{anterior: array{jd: float, margen_horas: float}|null, siguiente: array{jd: float, margen_horas: float}|null}>
     */
    public static function lunasCercanas(float $jdUT): array
    {
        return LunasCercanas::lunasCercanas($jdUT);
    }

    /**
     * El eclipse de Sol y el de Luna anteriores y siguientes a un instante (null el que cae fuera del rango).
     *
     * @return array<string, array{anterior: array{astro: string, clase: string, jd: float, jd_tt: float, gamma: float, magnitud: float|null, margen_horas: float}|null, siguiente: array{astro: string, clase: string, jd: float, jd_tt: float, gamma: float, magnitud: float|null, margen_horas: float}|null}>
     */
    public static function eclipsesCercanos(float $jdUT): array
    {
        return Eclipses::eclipsesCercanos($jdUT);
    }

    /**
     * Los solsticios y equinoccios de un año (astronómico) de un calendario, en orden.
     *
     * @return list<array{id: string, jd: float, margen_horas: float}>
     */
    public static function estacionesDelAnio(int $anio, string $calendario, float $zona = 0.0): array
    {
        return Estaciones::estacionesDelAnio($anio, $calendario, $zona);
    }

    /**
     * Las parejas de cuerpos cerca de 0°, 60°, 90°, 120° o 180° de separación (solo geometría).
     *
     * @param array<string, float> $longitudes lo que devuelve longitudes()
     * @return list<array{astros: array{string, string}, angulo: string, separacion: float, diferencia: float}>
     */
    public static function angulosEntreAstros(array $longitudes, float $tolerancia = 5.0): array
    {
        return Angulos::angulosEntreAstros($longitudes, $tolerancia);
    }
}

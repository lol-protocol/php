<?php

declare(strict_types=1);

namespace Efemerides\Pruebas;

use Efemerides\Efemerides;

/** Lo que tiene que lanzar (fechas que no existen, números que no son finitos, opciones inválidas) y el negativo diminuto que no da 360. */
function comprobarCasosDeError(): void
{
    Comprobador::lanza(fn () => Efemerides::validarFecha(1900, 2, 29, 'gregoriano'), '29/2/1900 gregoriano');
    Comprobador::igual(true, Efemerides::validarFecha(1900, 2, 29, 'juliano') > 0, '29/2/1900 juliano existe');
    Comprobador::lanza(fn () => Efemerides::validarFecha(2024, 4, 31, 'gregoriano'), '31 de abril');
    Comprobador::lanza(fn () => Efemerides::validarFecha(-3001, 1, 1, 'gregoriano'), 'año -3001');
    Comprobador::lanza(fn () => Efemerides::validarFecha(3001, 1, 1, 'juliano'), 'año 3001');
    Comprobador::lanza(fn () => Efemerides::validarFecha(2000, 1, 1, 'maya'), 'calendario desconocido');
    Comprobador::lanza(fn () => Efemerides::anioAstronomico(0, 'dC'), 'año 0 d. C.');
    Comprobador::lanza(fn () => Efemerides::anioAstronomico(5, 'ac'), 'era en minúscula');
    Comprobador::lanza(fn () => Efemerides::signoDeLongitud(10.0, 'ptolemaico'), 'sistema desconocido');
    Comprobador::lanza(fn () => Efemerides::signoDeLongitud(10.0, 'sideral'), 'sideral sin jdUT');
    Comprobador::lanza(fn () => Efemerides::signoDeLongitud(10.0, 'sideral', NAN), 'sideral con jdUT NaN');
    Comprobador::lanza(fn () => Efemerides::signoDeLongitud(NAN), 'longitud NaN');
    Comprobador::lanza(fn () => Efemerides::incertidumbre('pluton', 2451545.0), 'cuerpo desconocido');
    Comprobador::lanza(fn () => Efemerides::incertidumbre('constructor', 2451545.0), 'cuerpo desconocido');
    Comprobador::lanza(fn () => Efemerides::incertidumbre('sol', NAN), 'incertidumbre con jd NaN');
    Comprobador::lanza(fn () => Efemerides::deltaT(NAN), 'deltaT NaN');
    Comprobador::lanza(fn () => Efemerides::deltaT(INF), 'deltaT infinito');
    Comprobador::lanza(fn () => Efemerides::ayanamsa(NAN), 'ayanamsa NaN');
    Comprobador::lanza(fn () => Efemerides::faseLunar(NAN, 0.0), 'fase con sol NaN');
    Comprobador::lanza(fn () => Efemerides::faseLunar(0.0, INF), 'fase con luna infinita');
    Comprobador::lanza(fn () => Efemerides::margenDeSigno(NAN), 'margen NaN');
    Comprobador::lanza(fn () => Efemerides::fechaDeDiaJuliano(NAN, 'gregoriano'), 'fechaDeDiaJuliano NaN');
    Comprobador::lanza(fn () => Efemerides::diaJuliano(2000, 13, 1.0, 'gregoriano'), 'diaJuliano con mes 13');
    Comprobador::lanza(fn () => Efemerides::diaJuliano(2000, 0, 1.0, 'gregoriano'), 'diaJuliano con mes 0');
    Comprobador::lanza(fn () => Efemerides::diaJuliano(2000, 1, NAN, 'gregoriano'), 'diaJuliano con día NaN');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(1731, 2, 1, 'juliano', ['anioDesdeMarzo' => 'no']), 'anioDesdeMarzo no booleano');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(1731, 2, 1, 'juliano', ['anioDesdeMarzo' => 1]), 'anioDesdeMarzo = 1');

    // Un negativo diminuto no da 360 (grado 30, elongación 360): vuelve a 0.
    Comprobador::igual('aries', Efemerides::signoDeLongitud(-1e-15)['signo'], 'signo de -1e-15°');
    Comprobador::igual(0.0, Efemerides::signoDeLongitud(-1e-15)['grado'], 'grado de -1e-15°');
    Comprobador::igual(0.0, Efemerides::faseLunar(0.0, -1e-15)['elongacion'], 'elongación de -1e-15°');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(1731, 2, 1, 'gregoriano', ['anioDesdeMarzo' => true]), 'anioDesdeMarzo con calendario gregoriano');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(3000, 2, 1, 'juliano', ['anioDesdeMarzo' => true]), 'anioDesdeMarzo que pasa del rango');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['hora' => 24]), 'hora 24');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['hora' => -1]), 'hora -1');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['zona' => 15]), 'zona 15');
    Comprobador::lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['sistema' => 'x']), 'sistema x');
    Comprobador::lanza(fn () => Efemerides::longitudes(NAN), 'jd NaN');
    Comprobador::lanza(fn () => Efemerides::longitudes(Efemerides::diaJuliano(-3001, 1, 1.0, 'juliano')), 'jd antes del rango');
    Comprobador::lanza(fn () => Efemerides::longitudes(Efemerides::diaJuliano(3002, 1, 1.0, 'juliano')), 'jd después del rango');
    /** @var mixed $anioComoTexto el tipo se rechaza en tiempo de ejecución (strict_types), no al analizar */
    $anioComoTexto = '2000';
    Comprobador::lanza(fn () => Efemerides::validarFecha($anioComoTexto, 1, 1, 'gregoriano'), 'año como texto (strict_types)');
}

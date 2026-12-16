<?php

declare(strict_types=1);

namespace Efemerides\Pruebas;

use Efemerides\Efemerides;

/** Los ejemplos del README, y el caso de Mercurio en la cúspide, que cruza el límite Capricornio–Acuario y retrocede el mismo día. */
function comprobarEjemplosDelReadme(): void
{
    Comprobador::cerca(2451545.0, Efemerides::diaJuliano(2000, 1, 1.5, 'gregoriano'), 1e-9, 'J2000');
    Comprobador::igual(['anio' => 1582, 'mes' => 10, 'dia' => 5], Efemerides::convertirFecha(1582, 10, 15, 'gregoriano', 'juliano'), 'reforma de 1582');
    Comprobador::igual('aries', Efemerides::signoDeLongitud(0.0)['signo'], 'signo de 0°');
    Comprobador::igual('tauro', Efemerides::signoDeLongitud(30.0)['signo'], 'signo de 30°');
    Comprobador::igual('aries', Efemerides::signoDeLongitud(360.0)['signo'], 'signo de 360°');
    Comprobador::igual('piscis', Efemerides::signoDeLongitud(-0.5)['signo'], 'signo de -0,5°');
    Comprobador::igual('nueva', Efemerides::faseLunar(100.0, 100.0)['fase'], 'fase nueva');
    Comprobador::igual('llena', Efemerides::faseLunar(100.0, 280.0)['fase'], 'fase llena');
    Comprobador::igual('menguante', Efemerides::faseLunar(0.0, 337.4)['fase'], 'fase menguante 337,4°');
    Comprobador::igual('nueva', Efemerides::faseLunar(0.0, 337.6)['fase'], 'fase nueva 337,6°');
    Comprobador::igual(-3000, Efemerides::anioAstronomico(3001, 'aC'), '3001 a. C.');
    Comprobador::igual(['capricornio'], Efemerides::posicionesDeUnaFecha(1987, 1, 27, 'gregoriano', ['hora' => 14.5, 'zona' => -5])['signos']['luna'], 'luna de 1987-01-27 14:30 (UT-5)');

    // Mercurio cruza el límite Capricornio–Acuario el 4 de enero de 1970 y retrocede ese mismo día: pasa por los dos signos.
    Comprobador::igual(['capricornio', 'acuario'], Efemerides::posicionesDeUnaFecha(1970, 1, 4, 'gregoriano')['signos']['mercurio'], 'Mercurio el 4/1/1970');
}

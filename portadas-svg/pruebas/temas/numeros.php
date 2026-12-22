<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Numeros;

/** Pruebas de Numeros: milímetros, decimales y redondeo. */

return [
    'Numeros::mm y Numeros::sinCeros quitan los ceros sobrantes' => function (): void {
        igual('461,6', Numeros::mm(461.6));
        igual('135', Numeros::mm(135.0));
        igual('0', Numeros::mm(0.0));
        igual('4.8', Numeros::sinCeros(4.8, 3));
        igual('100', Numeros::sinCeros(100.0, 3));
        igual('0.333333', Numeros::sinCeros(1 / 3, 6));
    },

    'Numeros lee decimales con punto o coma y rechaza todo lo demás' => function (): void {
        igual(5.6, Numeros::decimal('5,6'));
        igual(5.6, Numeros::decimal('5.6'));
        igual(0.0, Numeros::decimal('0'));
        igual(null, Numeros::decimal('-5')); // sin signo, salvo que se pida
        igual(-45.5, Numeros::decimal('-45,5', true));
        foreach (['', 'abc', '1.000,5', '1e3', ' 5', '5 ', '5,', ',5', '--5'] as $malo) {
            igual(null, Numeros::decimal($malo, true));
        }
    },

    'Numeros::redondear redondea la mitad hacia afuera con las 15 cifras de siempre, en cualquier versión de PHP' => function (): void {
        // Estos son los casos en que round() y number_format() de PHP 8.4 dan otra cosa que los de 8.3.
        aproximado(1.001, Numeros::redondear(1.0005, 3));
        aproximado(5.06, Numeros::redondear(5.055, 2));
        aproximado(-5.06, Numeros::redondear(-5.055, 2));
        aproximado(2.0, Numeros::redondear(1.5, 0));
        aproximado(0.0, Numeros::redondear(-0.0001, 3));
        igual('1.001', Numeros::sinCeros(1.0005, 3));
        igual('5,06', Numeros::sinCeros(5.055, 2, ','));
        igual('0', Numeros::sinCeros(-0.0001, 3));
        igual('135', Numeros::sinCeros(135.0, 3));
    },
    'Numeros::coma da un decimal con coma' => function (): void {
        igual('4,5', Numeros::coma(4.5));
        igual('0,0', Numeros::coma(0.0));
        igual('12,3', Numeros::coma(12.34));
    },
];

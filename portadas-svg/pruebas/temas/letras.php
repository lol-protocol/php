<?php

declare(strict_types=1);

use PortadasSvg\Texto\Letras;

/** Pruebas de Letras: tramos de letras y letras sin repetir. */

return [
    'Letras::trozo toma un tramo de letras, también con acentos y escrituras de varios bytes' => function (): void {
        igual('bc', Letras::trozo(['a', 'b', 'c', 'd'], 1, 2));
        igual('cd', Letras::trozo(['a', 'b', 'c', 'd'], 2));
        igual('éñ', Letras::trozo(mb_str_split('aéñ'), 1));
        igual('', Letras::trozo([], 0));
    },
    'Letras::sinRepetir deja cada letra una vez y en el orden en que salió' => function (): void {
        igual('ban c', Letras::sinRepetir(mb_str_split('banana c')));
        igual('ab1', Letras::sinRepetir(['a', 'b', 'a', '1', 'b']));
        igual('', Letras::sinRepetir([]));
    },
];

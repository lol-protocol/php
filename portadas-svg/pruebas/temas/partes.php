<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Partes;

/** Pruebas de Partes: unir las partes de un rótulo sin huecos. */

return [
    'Partes::unir salta las partes vacías y no deja separadores sueltos' => function (): void {
        igual('Editorial · Colección · Vol. 2', Partes::unir(['Editorial', 'Colección', 'Vol. 2']));
        igual('Colección', Partes::unir(['', 'Colección', '']));
        igual('', Partes::unir(['', '']));
        igual('a | b', Partes::unir(['a', '', 'b'], ' | '));
    },
];

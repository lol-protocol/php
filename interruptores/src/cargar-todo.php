<?php

declare(strict_types=1);

// Carga todo el código de interruptores de una vez, para el panel, bin/ y las pruebas. Los consumidores del repositorio
// solo cargan Interruptores.php, que trae sus propios módulos.

// Sin mbstring (en Ubuntu es un paquete aparte) un cambio se guardaba y fallaba al anotarlo: mejor no arrancar.
if (!extension_loaded('mbstring')) {
    throw new \RuntimeException('Falta la extensión mbstring de PHP (en Ubuntu: sudo apt install php-mbstring).');
}

foreach (['Archivos', 'Tiempo', 'Interruptores', 'Escenas', 'Programados', 'Usuarios', 'RegistroJsonl', 'Ip', 'Consola', 'TablasMarkdown', 'GeneradorFunciones'] as $modulo) {
    require_once __DIR__ . "/{$modulo}.php";
}

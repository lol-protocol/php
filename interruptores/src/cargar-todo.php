<?php

declare(strict_types=1);

// Carga todo el código de interruptores de una vez, para el panel, bin/ y las pruebas. Los consumidores del repositorio
// solo cargan Interruptores.php, que trae sus propios módulos.

foreach (['Archivos', 'Tiempo', 'Interruptores', 'Escenas', 'Programados', 'Usuarios', 'RegistroJsonl', 'Ip', 'Consola', 'TablasMarkdown', 'GeneradorFunciones'] as $modulo) {
    require_once __DIR__ . "/{$modulo}.php";
}

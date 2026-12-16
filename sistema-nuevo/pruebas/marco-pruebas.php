<?php

declare(strict_types=1);

/**
 * Framework de pruebas mínimo, sin dependencias (no hay phpunit instalado acá). Cada tema vive en marco/:
 * aserciones y resumen, lectura del código fuente, y procesos o servidores de verdad.
 */

require_once __DIR__ . '/marco/aserciones.php';
require_once __DIR__ . '/marco/fuentes.php';
require_once __DIR__ . '/marco/procesos.php';

<?php

declare(strict_types=1);

/**
 * Funciones de apoyo compartidas por los endpoints. Cada tema vive en su archivo de ayudantes/:
 * respuestas y errores, lectura de la query y alcance (deltas y presets de país).
 */

require_once __DIR__ . '/ayudantes/respuestas.php';
require_once __DIR__ . '/ayudantes/consulta.php';
require_once __DIR__ . '/ayudantes/alcance.php';

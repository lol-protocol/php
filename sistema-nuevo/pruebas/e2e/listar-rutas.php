<?php

declare(strict_types=1);

use SistemaNuevo\Api\Rutas;

require_once __DIR__ . '/../../servidor-php/codigo/cargador.php';

// Para peticiones-api.e2e.cjs: las rutas de la API tal como las ve el router, en JSON {"ruta": maneja_la_sesion}.
// Las lee de la tabla real (Api/Rutas.php) en vez de buscarlas con una regex en el código fuente.
$rutas = [];
foreach (array_keys(Rutas::RUTAS) as $patron) {
    $rutas[$patron] = Rutas::resolver(str_replace('{id}', '1', $patron))['sesion'] ?? null;
}
echo json_encode($rutas, JSON_UNESCAPED_SLASHES);

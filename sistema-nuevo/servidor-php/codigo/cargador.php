<?php

declare(strict_types=1);

/**
 * Cargador de clases del backend: `SistemaNuevo\<Módulo>\<Clase>` está en `<Módulo>/<Clase>.php`, al lado de este
 * archivo. Es lo único que hay que cargar a mano; ningún archivo encadena `require_once` de otros.
 */

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'SistemaNuevo\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $archivo = __DIR__ . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});

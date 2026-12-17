<?php

declare(strict_types=1);

// Cargador único de las clases del comprobador: bin/ y pruebas/ lo incluyen en vez de repetir los require.

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'LolProtocol\\NewsletterPlugin\\Docs\\';
    if (!str_starts_with($clase, $prefijo)) {
        return;
    }
    $archivo = __DIR__ . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});

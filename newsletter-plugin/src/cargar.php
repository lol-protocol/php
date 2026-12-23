<?php

declare(strict_types=1);

// Cargador único: bin/ y pruebas/ lo incluyen en vez de repetir los require.
// El comprobador de documentos vive en src/ (espacio `Docs`) y el plugin, en plugin/.

spl_autoload_register(static function (string $clase): void {
    $carpetas = [
        'LolProtocol\\NewsletterPlugin\\Docs\\' => __DIR__,
        'LolProtocol\\NewsletterPlugin\\' => dirname(__DIR__) . '/plugin',
    ];
    foreach ($carpetas as $prefijo => $carpeta) {
        if (str_starts_with($clase, $prefijo)) {
            $archivo = $carpeta . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
            if (is_file($archivo)) {
                require_once $archivo;
            }
            return;
        }
    }
});

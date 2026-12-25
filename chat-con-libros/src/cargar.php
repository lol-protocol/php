<?php
declare(strict_types=1);

// Sin mbstring no funciona nada, y PHP lo diría con un «Call to undefined function» que no ayuda.
if (!extension_loaded('mbstring')) {
    $aviso = 'Falta la extensión mbstring de PHP. En Ubuntu: sudo apt install php-mbstring php-zip php-xml. '
        . 'En Windows: actívala en php.ini (los pasos están en 00-LEEME.md).';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $aviso . "\n");
    } else {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $aviso], JSON_UNESCAPED_UNICODE);
    }
    exit(1);
}

// Cargador mínimo: ChatLibros\Libros\Libro -> src/Libros/Libro.php. El núcleo no necesita Composer.
// Solo si existe vendor/ (el modo con IA instala el SDK de Anthropic con Composer), se carga también.
if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'ChatLibros\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $archivo = __DIR__ . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});

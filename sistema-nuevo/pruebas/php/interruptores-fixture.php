<?php

declare(strict_types=1);

/**
 * Lo que comparten las pruebas de interruptores: una carpeta temporal con copias de interruptores/ ($interruptores),
 * api_exigir_funcion() sin servidor ($exigir) y la limpieza al terminar. Lo cargan interruptores-test.php y
 * interruptores-extremo-test.php; las variables quedan en el ámbito del ejecutor.
 */

require_once __DIR__ . '/../../servidor-php/codigo/api/ayudantes.php';
require_once __DIR__ . '/../../servidor-php/codigo/api/interruptores.php';
require_once __DIR__ . '/../../servidor-php/codigo/rutas.php';

// Las funciones de la API que se pueden apagar con los interruptores del repositorio (interruptores/):
// api_exigir_funcion() y el cableado de publico/index.php. Sin BACKOFFICE_INTERRUPTORES, la API es la de siempre.

ini_set('error_log', '/dev/null'); // api_exigir_funcion() anota en el log los interruptores ilegibles; aquí no estorba

$repo = realpath(__DIR__ . '/../../../interruptores');
assert_verdadero(is_string($repo) && is_file($repo . '/catalogo.json'), 'interruptores: la carpeta interruptores/ del repositorio está al lado');
$base = sys_get_temp_dir() . '/sistema-nuevo-interruptores-' . bin2hex(random_bytes(4));
mkdir($base, 0775, true);

/**
 * Una copia de interruptores/ (código y catálogo) con el estado que se pida; $catalogo puede cambiar el catálogo.
 *
 * @param array<string,bool> $estado
 */
$interruptores = function (string $nombre, array $estado, ?callable $catalogo = null) use ($repo, $base): string {
    $dir = "$base/$nombre";
    mkdir("$dir/src", 0775, true);
    mkdir("$dir/var", 0775, true);
    $crudo = (string) file_get_contents("$repo/catalogo.json");
    if ($catalogo !== null) {
        $datos = json_decode($crudo, true);
        $crudo = json_encode($catalogo($datos), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    file_put_contents("$dir/catalogo.json", $crudo);
    foreach (['Interruptores.php', 'Excepciones.php', 'RegistroJsonl.php'] as $archivo) {
        copy("$repo/src/$archivo", "$dir/src/$archivo");
    }
    file_put_contents("$dir/var/estado.json", json_encode($estado, JSON_THROW_ON_ERROR));
    return $dir;
};

/** @return array{ok:bool,estado:int,codigo:?string} */
$exigir = function (string $handler, ?string $carpeta) use (&$exigir): array {
    http_response_code(200);
    ob_start();
    $ok = api_exigir_funcion($handler, $carpeta);
    $crudo = (string) ob_get_clean();
    $cuerpo = json_decode($crudo === '' ? '{}' : $crudo, true);
    return ['ok' => $ok, 'estado' => http_response_code(), 'codigo' => is_array($cuerpo) ? ($cuerpo['codigo'] ?? null) : null];
};

register_shutdown_function(static function () use ($base): void {
    $borrar = function (string $ruta) use (&$borrar): void {
        if (is_file($ruta) || is_link($ruta)) {
            unlink($ruta);
            return;
        }
        foreach (scandir($ruta) ?: [] as $e) {
            if ($e !== '.' && $e !== '..') {
                $borrar("$ruta/$e");
            }
        }
        rmdir($ruta);
    };
    $borrar($base);
});

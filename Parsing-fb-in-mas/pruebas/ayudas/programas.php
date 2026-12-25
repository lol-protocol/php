<?php

declare(strict_types=1);

/**
 * Corre un programa de bin/ en otro proceso, sin pasar por la terminal.
 *
 * @param list<string> $argumentos
 * @return array{int, string, string} código de salida, salida estándar y salida de errores
 */
function ejecutar(string $programa, array $argumentos): array
{
    // La salida de errores va a un archivo: con dos tuberías, una que se llene mientras se lee la otra lo deja colgado.
    $errores = tmpfile();
    if ($errores === false) {
        throw new RuntimeException('No se pudo crear un archivo temporal.');
    }
    $proceso = proc_open([PHP_BINARY, __DIR__ . "/../../bin/$programa.php", ...$argumentos], [1 => ['pipe', 'w'], 2 => $errores], $tuberias);
    if ($proceso === false) {
        throw new RuntimeException("No se pudo correr $programa.php.");
    }
    $salida = (string) stream_get_contents($tuberias[1]);
    fclose($tuberias[1]);
    $codigo = proc_close($proceso);
    rewind($errores);

    return [$codigo, $salida, (string) stream_get_contents($errores)];
}

/**
 * Lo mismo que ejecutar(), con las dos salidas separadas en líneas.
 *
 * @param list<string> $argumentos
 * @return array{int, list<string>, list<string>}
 */
function correr(string $programa, array $argumentos): array
{
    [$codigo, $salida, $errores] = ejecutar($programa, $argumentos);
    $lineas = static fn (string $texto): array => $texto === '' ? [] : explode("\n", rtrim($texto, "\n"));

    return [$codigo, $lineas($salida), $lineas($errores)];
}

/**
 * Un flujo en memoria con ese contenido, listo para leerlo desde el principio (y para escribir en él).
 *
 * @return resource
 */
function memoria(string $contenido = '')
{
    $f = fopen('php://memory', 'w+b');
    if ($f === false) {
        throw new RuntimeException('php://memory no se pudo abrir');
    }
    fwrite($f, $contenido);
    rewind($f);
    return $f;
}

/** Una carpeta temporal vacía, que se borra con lo que tenga dentro al terminar las pruebas. */
function carpetaTemporal(): string
{
    $carpeta = sys_get_temp_dir() . '/pfm-' . bin2hex(random_bytes(6));
    mkdir($carpeta);
    register_shutdown_function(static function () use ($carpeta): void {
        $dentro = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($carpeta, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        /** @var SplFileInfo $ruta */
        foreach ($dentro as $ruta) {
            $ruta->isDir() ? rmdir($ruta->getPathname()) : unlink($ruta->getPathname());
        }
        rmdir($carpeta);
    });

    return $carpeta;
}

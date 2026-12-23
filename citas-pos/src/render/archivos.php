<?php

declare(strict_types=1);

/** Comparar y escribir las piezas en una carpeta. */

/** @return list<string> rutas relativas de todo lo que hay en la carpeta (por defecto CARPETA_PIEZAS) */
function archivosExistentes(string $carpeta = CARPETA_PIEZAS): array
{
    if (!is_dir($carpeta)) {
        return [];
    }
    $rutas = [];
    $recorrido = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($carpeta, FilesystemIterator::SKIP_DOTS));
    foreach ($recorrido as $archivo) {
        if ($archivo->isFile()) {
            $rutas[] = str_replace('\\', '/', substr($archivo->getPathname(), strlen($carpeta) + 1));
        }
    }
    sort($rutas);
    return $rutas;
}

/**
 * Qué falta o sobra en la carpeta (por defecto CARPETA_PIEZAS) respecto de lo que se generaría.
 *
 * @param array<string, string> $archivos
 * @return list<string>
 */
function diferenciasConLoGuardado(array $archivos, string $carpeta = CARPETA_PIEZAS): array
{
    $diferencias = [];
    foreach ($archivos as $ruta => $contenido) {
        if (!is_file($carpeta . '/' . $ruta) || file_get_contents($carpeta . '/' . $ruta) !== $contenido) {
            $diferencias[] = "$ruta no está al día";
        }
    }
    foreach (array_diff(archivosExistentes($carpeta), array_keys($archivos)) as $sobra) {
        $diferencias[] = "$sobra sobra (ya no se genera)";
    }
    return $diferencias;
}

/**
 * Deja la carpeta igual a $archivos: borra lo que ya no se genera y escribe el resto.
 *
 * @param array<string, string> $archivos
 */
function escribirPiezas(string $carpeta, array $archivos): void
{
    foreach (array_diff(archivosExistentes($carpeta), array_keys($archivos)) as $sobra) {
        unlink($carpeta . '/' . $sobra);
    }
    foreach ($archivos as $ruta => $contenido) {
        $destino = $carpeta . '/' . $ruta;
        if (!is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0775, true);
        }
        file_put_contents($destino, $contenido);
    }
}

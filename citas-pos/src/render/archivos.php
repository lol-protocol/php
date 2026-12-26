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

/** ¿Tiene el nombre de algo que render.php genera (hoja, script, demo o una pieza por canal)? */
function esNombreDePieza(string $ruta): bool
{
    return preg_match('/(?:^|\/)(?:citas-pos[a-z-]*\.(?:css|js)|demo-juego\.html|[^\/]+\.(?:sitio|correo|juego)\.html)\z/', $ruta) === 1;
}

/**
 * Deja la carpeta igual a $archivos: borra lo que ya no se genera y escribe el resto. En generado/piezas/ borra todo lo que sobra; en
 * otra carpeta (--destino), solo lo que tiene nombre de pieza (esNombreDePieza()): si apunta a una carpeta con otras
 * cosas, esas se quedan.
 *
 * @param array<string, string> $archivos
 * @throws RuntimeException si no se puede borrar, crear o escribir algo
 */
function escribirPiezas(string $carpeta, array $archivos): void
{
    foreach (array_diff(archivosExistentes($carpeta), array_keys($archivos)) as $sobra) {
        if (($carpeta === CARPETA_PIEZAS || esNombreDePieza($sobra)) && !@unlink($carpeta . '/' . $sobra)) {
            throw new RuntimeException("no se pudo borrar $carpeta/$sobra");
        }
    }
    foreach ($archivos as $ruta => $contenido) {
        $destino = $carpeta . '/' . $ruta;
        if (!is_dir(dirname($destino)) && !@mkdir(dirname($destino), 0775, true) && !is_dir(dirname($destino))) {
            throw new RuntimeException('no se pudo crear la carpeta ' . dirname($destino));
        }
        if (@file_put_contents($destino, $contenido) === false) {
            throw new RuntimeException("no se pudo escribir $destino");
        }
    }
}

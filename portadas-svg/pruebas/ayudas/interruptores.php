<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;

/** Copia el código y el catálogo de interruptores a $destino, con el estado que se pida. */
/**
 * @param array<string, bool> $estado
 */
function interruptoresTemporales(string $destino, array $estado): string
{
    $origen = dirname(__DIR__, 3) . '/interruptores';
    mkdir("$destino/src", 0775, true);
    mkdir("$destino/var", 0775, true);
    copy("$origen/catalogo.json", "$destino/catalogo.json");
    // Todo el código de interruptores: la clase carga sus módulos hermanos, así que no se listan a mano.
    foreach (glob("$origen/src/*.php") ?: [] as $archivo) {
        copy($archivo, "$destino/src/" . basename($archivo));
    }
    file_put_contents("$destino/var/estado.json", json_encode($estado, JSON_PRETTY_PRINT));
    return $destino;
}

/** Rutas de todos los archivos con ese nombre dentro de $dir (a cualquier profundidad). */
/**
 * @return list<string>
 */
function buscarArchivo(string $dir, string $nombre): array
{
    $encontrados = [];
    if (!is_dir($dir)) {
        return $encontrados;
    }
    $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterador as $archivo) {
        if (!$archivo instanceof SplFileInfo) {
            continue;
        }
        if ($archivo->getFilename() === $nombre) {
            $encontrados[] = $archivo->getPathname();
        }
    }
    return $encontrados;
}

<?php
declare(strict_types=1);

/*
 * Pruebas del núcleo en PHP, sin dependencias:  php pruebas/ejecutar.php
 * Salen con 1 si alguna falla. La versión en Java (java/pruebas/) hace las mismas comprobaciones.
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Busqueda\CacheDeTerminos;
use ChatLibros\Busqueda\Indice;
use ChatLibros\Chat\Conversador;
use ChatLibros\Chat\Dialogo;
use ChatLibros\Estilo\Modernizador;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Ia\Generador;
use ChatLibros\Ia\GeneradorClaude;
use ChatLibros\Ia\GeneradorError;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Epub;
use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Texto\Equivalencias;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Sinonimos;
use ChatLibros\Web\Api;

$raiz = dirname(__DIR__);
$fallos = 0;
$total = 0;

function comprobar(string $nombre, bool $ok, string $detalle = ''): void
{
    global $fallos, $total;
    $total++;
    if ($ok) {
        echo "  ok    $nombre\n";
        return;
    }
    $fallos++;
    echo "  FALLA $nombre" . ($detalle !== '' ? " — $detalle" : '') . "\n";
}

/**
 * @deprecated desde 2026-12: usar Lineas::delArchivo (o Lineas::filasDelArchivo para los TSV), que es lo mismo y lo comparten el código y los scripts.
 * @return list<string> las líneas de un archivo de pruebas, sin las vacías ni los comentarios
 */
function lineas_de(string $ruta): array
{
    return Lineas::delArchivo($ruta);
}

/** El archivo del cuento de muestra en un idioma. */
function cuento_de(string $codigo): string
{
    return $codigo === 'es' ? 'muestra.txt' : "muestra-$codigo.txt";
}

/** @var list<string> las carpetas temporales de estas pruebas, que se borran solas al terminar */
$carpetasTemporales = [];

/** Una carpeta temporal propia de estas pruebas: se borra sola al terminar, también si una prueba falla. */
function carpeta_temporal(string $etiqueta): string
{
    global $carpetasTemporales;
    $ruta = sys_get_temp_dir() . "/chat-libros-pruebas-$etiqueta-" . getmypid();
    mkdir($ruta, 0700, true);
    $carpetasTemporales[] = $ruta;
    return $ruta;
}

register_shutdown_function(static function (): void {
    global $carpetasTemporales;
    foreach ($carpetasTemporales as $carpeta) {
        $contenido = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($carpeta, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($contenido as $f) {
            $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
        }
        rmdir($carpeta);
    }
});

/**
 * Crea un árbol de archivos bajo $base: «ruta relativa» => contenido, con las carpetas que haga falta; una ruta que
 * termina en «/» es una carpeta vacía.
 *
 * @param array<string,string> $archivos
 */
function crear_arbol(string $base, array $archivos): void
{
    foreach ($archivos as $relativa => $contenido) {
        $destino = "$base/$relativa";
        if (str_ends_with($relativa, '/')) {
            mkdir($destino, 0700, true);
            continue;
        }
        is_dir(dirname($destino)) || mkdir(dirname($destino), 0700, true);
        file_put_contents($destino, $contenido);
    }
}

/** Si entre las citas de una pregunta está alguno de los pasajes aceptables («3,4»: sus números en el libro). */
function acierta_pasaje(Conversador $conversador, string $pregunta, string $aceptables): bool
{
    $textos = array_column($conversador->libro()->pasajes, 'texto');
    foreach ($conversador->pasajesPara($pregunta, Conversador::MAX_CITAS) as $cita) {
        if (in_array((string) array_search($cita['texto'], $textos, true), explode(',', $aceptables), true)) {
            return true;
        }
    }
    return false;
}

$libro = Libro::desdeArchivo("$raiz/datos/estaticos/ejemplos/muestra.txt");
$sinonimos = Sinonimos::desdeArchivos("$raiz/datos/estaticos/sinonimos/es.tsv");
$conversador = new Conversador($libro, $sinonimos);

// Las pruebas, por tema, en pruebas/secciones/. Se cargan aquí, en este orden, y comparten las variables de arriba.
foreach (glob(__DIR__ . '/secciones/*.php') ?: [] as $seccion) {
    require $seccion;
}

echo "\n$total pruebas, $fallos fallos\n";
exit($fallos === 0 ? 0 : 1);

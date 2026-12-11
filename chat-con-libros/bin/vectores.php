<?php
declare(strict_types=1);

/*
 * Genera los archivos de pruebas que comparten PHP y Java (la versión en Java lee los mismos y tiene que dar lo mismo):
 *
 *   pruebas/datos/vectores.tsv           para cada consulta de pruebas/datos/consultas.txt, el pasaje que queda primero en el cuento en
 *                                  español (datos/estaticos/ejemplos/muestra.txt) y su puntaje coseno con seis decimales
 *   pruebas/datos/vectores-idiomas.tsv   para cada frase de pruebas/datos/frases-idiomas.tsv, los términos de búsqueda que salen
 *   pruebas/datos/vectores-cruzados.tsv  para cada pregunta de pruebas/datos/evaluacion-cruzada.tsv (hecha sobre un libro en otro idioma), los
 *                                  términos con que se busca y el pasaje que queda primero con su puntaje
 *   pruebas/datos/vectores-libros.tsv    de cada cuento de datos/estaticos/ejemplos/: su idioma, título, autor y pasajes; y para cada pregunta de
 *                                  pruebas/datos/evaluacion-idiomas.tsv, el pasaje que queda primero y su puntaje
 *
 *   php bin/vectores.php > pruebas/datos/vectores.tsv     # solo el primero, por la salida estándar
 *   php bin/vectores.php --escribir                 # regenera los cuatro
 *   php bin/vectores.php --comprobar                # sale con 1 si alguno no coincide
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Busqueda\Indice;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Sinonimos;

$raiz = __DIR__ . '/..';

/** @return list<string> las líneas de un archivo de pruebas, sin las vacías ni los comentarios */
function lineas(string $ruta): array
{
    return Lineas::delArchivo($ruta);
}

/** @param list<string> $filas el encabezado y las filas de un archivo de vectores */
function tsv(array $filas): string
{
    return implode("\n", $filas) . "\n";
}

function vectoresEspanol(string $raiz): string
{
    $libro = Libro::desdeArchivo("$raiz/datos/estaticos/ejemplos/muestra.txt");
    $terminos = [];
    foreach ($libro->pasajes as $pasaje) {
        $terminos[] = Normalizador::terminos($pasaje['texto']);
    }
    $indice = new Indice($terminos);
    $sinonimos = Sinonimos::desdeArchivos("$raiz/datos/estaticos/sinonimos/es.tsv");

    $salida = ["# consulta\tpasaje_primero\tpuntaje"];
    foreach (lineas("$raiz/pruebas/datos/consultas.txt") as $consulta) {
        $mejor = $indice->buscar($sinonimos->expandir(Normalizador::terminos($consulta)), 1)[0];
        $salida[] = sprintf("%s\t%d\t%.6f", $consulta, $mejor['pasaje'], $mejor['puntaje']);
    }
    return tsv($salida);
}

function vectoresIdiomas(string $raiz): string
{
    $salida = ["# código\tfrase\ttérminos (separados por un espacio)"];
    foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/frases-idiomas.tsv", 2) as [$codigo, $frase]) {
        $salida[] = "$codigo\t$frase\t" . implode(' ', Idioma::cargar($codigo)->terminos($frase));
    }
    return tsv($salida);
}

function vectoresLibros(string $raiz): string
{
    $salida = ["# @libro\truta\tidioma\ttítulo\tautor\tpasajes   |   pregunta\truta\tpregunta\tpasaje_primero\tpuntaje"];
    $archivos = glob("$raiz/datos/estaticos/ejemplos/muestra*.txt") ?: [];
    sort($archivos);
    $libros = [];
    foreach ($archivos as $archivo) {
        $ruta = 'datos/estaticos/ejemplos/' . basename($archivo);
        $libros[$ruta] = Libro::desdeArchivo($archivo);
        $l = $libros[$ruta];
        $salida[] = "@libro\t$ruta\t{$l->idioma}\t{$l->titulo}\t{$l->autor}\t" . count($l->pasajes);
    }
    foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-idiomas.tsv") as [$ruta, $pregunta]) {
        $libro = $libros[$ruta];
        $idioma = Idioma::cargar($libro->idioma);
        $indice = new Indice(array_map(static fn (array $p): array => $idioma->terminos($p['texto']), $libro->pasajes));
        $sinonimos = Biblioteca::sinonimosDeRuta($raiz, "$raiz/$ruta", $libro);
        $mejor = $indice->buscar($sinonimos->expandir($idioma->terminos($pregunta)), 1)[0];
        $salida[] = sprintf("pregunta\t%s\t%s\t%d\t%.6f", $ruta, $pregunta, $mejor['pasaje'], $mejor['puntaje']);
    }
    return tsv($salida);
}

function vectoresCruzados(string $raiz): string
{
    $salida = ["# libro\tpregunta\ttérminos con que se busca (separados por un espacio)\tpasaje_primero (-1 si ninguno pasa el umbral)\tpuntaje"];
    foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-cruzada.tsv") as [, $ruta, $pregunta]) {
        $conversador = Biblioteca::conversadorDeRuta($raiz, "$raiz/$ruta");
        $libro = $conversador->libro();
        $primero = $conversador->pasajesPara($pregunta, 1)[0] ?? null;
        $indice = $primero === null ? -1 : (int) array_search($primero['texto'], array_column($libro->pasajes, 'texto'), true);
        $salida[] = sprintf("%s\t%s\t%s\t%d\t%.6f", $ruta, $pregunta, implode(' ', $conversador->terminosParaBuscar($pregunta)), $indice, $primero['puntaje'] ?? 0.0);
    }
    return tsv($salida);
}

$archivos = [
    'pruebas/datos/vectores.tsv' => vectoresEspanol($raiz),
    'pruebas/datos/vectores-idiomas.tsv' => vectoresIdiomas($raiz),
    'pruebas/datos/vectores-libros.tsv' => vectoresLibros($raiz),
    'pruebas/datos/vectores-cruzados.tsv' => vectoresCruzados($raiz),
];

if (in_array('--comprobar', $argv, true)) {
    $fallo = false;
    foreach ($archivos as $ruta => $contenido) {
        if (@file_get_contents("$raiz/$ruta") !== $contenido) {
            fwrite(STDERR, "$ruta no está al día: php bin/vectores.php --escribir\n");
            $fallo = true;
        }
    }
    if ($fallo) {
        exit(1);
    }
    echo "pruebas/datos/vectores*.tsv al día\n";
    exit(0);
}
if (in_array('--escribir', $argv, true)) {
    foreach ($archivos as $ruta => $contenido) {
        file_put_contents("$raiz/$ruta", $contenido);
        echo "Escribí $ruta\n";
    }
    exit(0);
}
echo $archivos['pruebas/datos/vectores.tsv'];

<?php
declare(strict_types=1);

/*
 * Genera los archivos de pruebas que comparten PHP y Java (la versión en Java lee los mismos y tiene que dar lo mismo):
 *
 *   pruebas/vectores.tsv           para cada consulta de pruebas/consultas.txt, el pasaje que queda primero en el cuento en
 *                                  español (ejemplos/muestra.txt) y su puntaje coseno con seis decimales
 *   pruebas/vectores-idiomas.tsv   para cada frase de pruebas/frases-idiomas.tsv, los términos de búsqueda que salen
 *   pruebas/vectores-cruzados.tsv  para cada pregunta de pruebas/evaluacion-cruzada.tsv (hecha sobre un libro en otro idioma), los
 *                                  términos con que se busca y el pasaje que queda primero con su puntaje
 *   pruebas/vectores-libros.tsv    de cada cuento de ejemplos/: su idioma, título, autor y pasajes; y para cada pregunta de
 *                                  pruebas/evaluacion-idiomas.tsv, el pasaje que queda primero y su puntaje
 *
 *   php bin/vectores.php > pruebas/vectores.tsv     # solo el primero, por la salida estándar
 *   php bin/vectores.php --escribir                 # regenera los cuatro
 *   php bin/vectores.php --comprobar                # sale con 1 si alguno no coincide
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Biblioteca;
use ChatLibros\Conversador;
use ChatLibros\Idioma;
use ChatLibros\Indice;
use ChatLibros\Libro;
use ChatLibros\Normaliza;
use ChatLibros\Sinonimos;

$raiz = __DIR__ . '/..';

/** @return list<string> las líneas de un archivo de pruebas, sin las vacías ni los comentarios */
function lineas(string $ruta): array
{
    return array_values(array_filter(
        file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
        static fn (string $l): bool => $l !== '' && $l[0] !== '#',
    ));
}

function vectoresEspanol(string $raiz): string
{
    $libro = Libro::desdeArchivo("$raiz/ejemplos/muestra.txt");
    $terminos = [];
    foreach ($libro->pasajes as $pasaje) {
        $terminos[] = Normaliza::terminos($pasaje['texto']);
    }
    $indice = new Indice($terminos);
    $sinonimos = Sinonimos::desdeArchivos("$raiz/datos/sinonimos/es.tsv");

    $salida = ["# consulta\tpasaje_primero\tpuntaje"];
    foreach (lineas("$raiz/pruebas/consultas.txt") as $consulta) {
        $mejor = $indice->buscar($sinonimos->expandir(Normaliza::terminos($consulta)), 1)[0];
        $salida[] = sprintf("%s\t%d\t%.6f", $consulta, $mejor['pasaje'], $mejor['puntaje']);
    }
    return implode("\n", $salida) . "\n";
}

function vectoresIdiomas(string $raiz): string
{
    $salida = ["# código\tfrase\ttérminos (separados por un espacio)"];
    foreach (lineas("$raiz/pruebas/frases-idiomas.tsv") as $linea) {
        [$codigo, $frase] = explode("\t", $linea, 2);
        $salida[] = "$codigo\t$frase\t" . implode(' ', Idioma::cargar($codigo)->terminos($frase));
    }
    return implode("\n", $salida) . "\n";
}

function vectoresLibros(string $raiz): string
{
    $salida = ["# @libro\truta\tidioma\ttítulo\tautor\tpasajes   |   pregunta\truta\tpregunta\tpasaje_primero\tpuntaje"];
    $archivos = glob("$raiz/ejemplos/muestra*.txt") ?: [];
    sort($archivos);
    $libros = [];
    foreach ($archivos as $archivo) {
        $ruta = 'ejemplos/' . basename($archivo);
        $libros[$ruta] = Libro::desdeArchivo($archivo);
        $l = $libros[$ruta];
        $salida[] = "@libro\t$ruta\t{$l->idioma}\t{$l->titulo}\t{$l->autor}\t" . count($l->pasajes);
    }
    foreach (lineas("$raiz/pruebas/evaluacion-idiomas.tsv") as $linea) {
        [$ruta, $pregunta] = explode("\t", $linea);
        $libro = $libros[$ruta];
        $idioma = Idioma::cargar($libro->idioma);
        $indice = new Indice(array_map(static fn (array $p): array => $idioma->terminos($p['texto']), $libro->pasajes));
        $sinonimos = Biblioteca::sinonimosDeRuta($raiz, "$raiz/$ruta", $libro);
        $mejor = $indice->buscar($sinonimos->expandir($idioma->terminos($pregunta)), 1)[0];
        $salida[] = sprintf("pregunta\t%s\t%s\t%d\t%.6f", $ruta, $pregunta, $mejor['pasaje'], $mejor['puntaje']);
    }
    return implode("\n", $salida) . "\n";
}

function vectoresCruzados(string $raiz): string
{
    $salida = ["# libro\tpregunta\ttérminos con que se busca (separados por un espacio)\tpasaje_primero (-1 si ninguno pasa el umbral)\tpuntaje"];
    foreach (lineas("$raiz/pruebas/evaluacion-cruzada.tsv") as $linea) {
        [, $ruta, $pregunta] = explode("\t", $linea);
        $libro = Libro::desdeArchivo("$raiz/$ruta");
        $conversador = new Conversador($libro, Biblioteca::sinonimosDeRuta($raiz, "$raiz/$ruta", $libro));
        $primero = $conversador->pasajesPara($pregunta, 1)[0] ?? null;
        $indice = $primero === null ? -1 : (int) array_search($primero['texto'], array_column($libro->pasajes, 'texto'), true);
        $salida[] = sprintf("%s\t%s\t%s\t%d\t%.6f", $ruta, $pregunta, implode(' ', $conversador->terminosParaBuscar($pregunta)), $indice, $primero['puntaje'] ?? 0.0);
    }
    return implode("\n", $salida) . "\n";
}

$archivos = [
    'pruebas/vectores.tsv' => vectoresEspanol($raiz),
    'pruebas/vectores-idiomas.tsv' => vectoresIdiomas($raiz),
    'pruebas/vectores-libros.tsv' => vectoresLibros($raiz),
    'pruebas/vectores-cruzados.tsv' => vectoresCruzados($raiz),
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
    echo "pruebas/vectores*.tsv al día\n";
    exit(0);
}
if (in_array('--escribir', $argv, true)) {
    foreach ($archivos as $ruta => $contenido) {
        file_put_contents("$raiz/$ruta", $contenido);
        echo "Escribí $ruta\n";
    }
    exit(0);
}
echo $archivos['pruebas/vectores.tsv'];

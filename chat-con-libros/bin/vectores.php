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
 *   pruebas/datos/vectores-largo.tsv     la búsqueda de libro largo sobre los cuentos de muestra: cómo se parten las oraciones, cuántas unidades
 *                                  salen de cada libro y las dos citas de cada pregunta de pruebas/datos/evaluacion-idiomas.tsv
 *   pruebas/datos/vectores-libros.tsv    de cada cuento de datos/estaticos/ejemplos/: su idioma, título, autor y pasajes; y para cada pregunta de
 *                                  pruebas/datos/evaluacion-idiomas.tsv, el pasaje que queda primero y su puntaje
 *   pruebas/datos/vectores-seguimiento.tsv  para cada pareja de pruebas/datos/seguimientos.tsv («¿Qué decía la carta?», «¿Y la hermana?»), si
 *                                  la segunda sigue a la primera y qué pasajes responden a las dos juntas
 *
 *   php bin/vectores.php > pruebas/datos/vectores.tsv     # solo el primero, por la salida estándar
 *   php bin/vectores.php --escribir                 # regenera los seis
 *   php bin/vectores.php --comprobar                # sale con 1 si alguno no coincide
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Consola\Consola;
use ChatLibros\Rutas;
use ChatLibros\Vectores\GeneradorDeVectores;

Consola::soloOpciones($argv, ['--comprobar', '--escribir'], 'uso: php bin/vectores.php [--escribir | --comprobar]');

$raiz = Rutas::raiz();
$archivos = GeneradorDeVectores::archivos($raiz);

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
        Consola::escribir("$raiz/$ruta", $contenido);
        echo "Escribí $ruta\n";
    }
    exit(0);
}
echo $archivos['pruebas/datos/vectores.tsv'];

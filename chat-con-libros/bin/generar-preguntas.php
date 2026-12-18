<?php
declare(strict_types=1);

/*
 * Arma preguntas de prueba a partir de un libro, para medirlas con bin/medir.php.
 *
 *   php bin/generar-preguntas.php libro.txt [--n=300] [--semilla=1] [--ruido=2] [--fuera=100 --de=otro-libro.txt] [--salida=preguntas.tsv]
 *
 * --ruido=N suma a cada pregunta N palabras corrientes del libro que no vienen del pasaje (las preguntas de verdad no comparten
 * todo su vocabulario con la respuesta). Con respuesta: «pregunta<TAB>clave» (las palabras de una oración y, como clave, la más rara de ella). Sin respuesta
 * (--fuera, con palabras de --de que no están en el libro): «pregunta<TAB>» con la clave vacía; medir.php las cuenta aparte,
 * como las que el chat tiene que dejar sin responder. La misma semilla da las mismas preguntas. Detalle en docs/medicion.md.
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Libros\Libro;
use ChatLibros\Medicion\GeneradorDePreguntas;

$archivo = null;
$opciones = ['n' => '300', 'semilla' => '1', 'fuera' => '0', 'de' => '', 'salida' => '', 'ruido' => '0'];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--(n|semilla|fuera|de|salida|ruido)=(.*)$/', $a, $m) === 1) {
        $opciones[$m[1]] = $m[2];
    } elseif ($archivo === null && !str_starts_with($a, '--')) {
        $archivo = $a;
    } else {
        $archivo = '';
    }
}
$n = (int) $opciones['n'];
$fuera = (int) $opciones['fuera'];
if ($archivo === null || $archivo === '' || $n < 0 || $fuera < 0 || ($fuera > 0 && $opciones['de'] === '')) {
    fwrite(STDERR, "uso: php bin/generar-preguntas.php libro.txt [--n=300] [--semilla=1] [--ruido=2] [--fuera=100 --de=otro-libro.txt] [--salida=preguntas.tsv]\n");
    exit(2);
}

$generador = new GeneradorDePreguntas(Libro::desdeArchivo($archivo), (int) $opciones['semilla']);
$lineas = ['# Preguntas generadas de ' . basename($archivo) . ' (semilla ' . (int) $opciones['semilla'] . '): ver docs/medicion.md'];
$conRespuesta = $generador->conRespuesta($n, max(0, (int) $opciones['ruido']));
foreach ($conRespuesta as $p) {
    $lineas[] = $p['pregunta'] . "\t" . implode('|', $p['claves']);
}
$sin = $fuera > 0 ? $generador->sinRespuesta(Libro::desdeArchivo($opciones['de']), $fuera) : [];
foreach ($sin as $pregunta) {
    $lineas[] = $pregunta . "\t";
}
$texto = implode("\n", $lineas) . "\n";
if ($opciones['salida'] !== '') {
    file_put_contents($opciones['salida'], $texto);
    fwrite(STDERR, 'Escribí ' . $opciones['salida'] . ': ' . count($conRespuesta) . ' con respuesta y ' . count($sin) . " sin ella.\n");
} else {
    echo $texto;
}
if (count($conRespuesta) < $n) {
    fwrite(STDERR, 'aviso: el libro dio para ' . count($conRespuesta) . " preguntas con respuesta, no $n.\n");
}

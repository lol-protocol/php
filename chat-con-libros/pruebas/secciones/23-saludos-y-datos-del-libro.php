<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: preguntas que empiezan con un saludo, «Autor:» en medio de una obra, un PDF que se pasa a
 * preparar-gutenberg.php y las cláusulas seguidas de una oración larga.
 */

use ChatLibros\Estilo\ElectorDeOracion;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Intenciones;

echo "Saludos con pregunta, datos del libro en medio del texto y cláusulas seguidas\n";
$esSaludos = Idioma::cargar('es');
$cuentoSaludado = Biblioteca::conversadorDeRuta(Rutas::raiz(), Rutas::raiz() . '/' . Rutas::LIBRO_DE_MUESTRA);
comprobar('un saludo delante de una pregunta no la tapa: se responde lo mismo que sin él',
    $cuentoSaludado->responder('Hola, ¿qué decía la carta?') === $cuentoSaludado->responder('¿qué decía la carta?')
    && $cuentoSaludado->responder('Hola, ¿quién es el autor?') === $cuentoSaludado->responder('¿quién es el autor?'));
comprobar('también si el saludo está en otro idioma que el libro',
    $cuentoSaludado->ideasParaBuscar('Hello, what did the letter say?') === $cuentoSaludado->ideasParaBuscar('what did the letter say?'));
$noSaludan = array_filter(['hola', '¡Hola!', 'Hola, Tomás', 'Hola, ¿cómo estás?', 'Hola, buenos días', '¿qué tal?'],
    static fn (string $p): bool => Intenciones::de($esSaludos, $p) !== 'saludo');
comprobar('un saludo con un nombre, una cortesía u otro saludo sigue siendo un saludo', $noSaludan === [], implode(' | ', $noSaludan));
comprobar('se quita el saludo más largo, entero («buenas noches», no solo «buenas»)',
    Intenciones::sinSaludo($esSaludos, 'Buenas noches, ¿quién es Ana?') === 'quién es Ana?'
    && Intenciones::sinSaludo($esSaludos, 'La hola del mar') === 'La hola del mar');
comprobar('en chino y japonés, que no separan palabras, también',
    Intenciones::de(Idioma::cargar('zh'), '你好，谁是作者？') === 'autor' && Intenciones::de(Idioma::cargar('ja'), 'こんにちは、手紙には何が書いてありましたか？') === null);

$obra = Libro::desdeTexto("Título: Drama\nAutor: Ana\nIdioma: es\n\n# Acto I\n\nSale el director.\n\nAutor: No me obligues a hablar.\n\nTítulo: el que quieras.");
comprobar('«Autor:» y «Título:» en medio de una obra son texto: no cambian los datos del libro ni se pierden',
    $obra->titulo === 'Drama' && $obra->autor === 'Ana' && count($obra->pasajes) === 3);

$carpetaPdf = carpeta_temporal('pdf-gutenberg');
file_put_contents("$carpetaPdf/libro.txt", "%PDF-1.4\n%\xE2\xE3 obj");
exec(PHP_BINARY . ' ' . escapeshellarg(Rutas::raiz() . '/bin/preparar-gutenberg.php') . ' ' . escapeshellarg("$carpetaPdf/libro.txt") . ' ' . escapeshellarg("$carpetaPdf/salida.txt") . ' 2>&1', $dichoDelPdf, $codigoDelPdf);
comprobar('preparar-gutenberg.php rechaza un PDF en vez de escribir un libro ilegible',
    $codigoDelPdf !== 0 && str_contains(implode(' ', $dichoDelPdf), 'es un PDF') && !is_file("$carpetaPdf/salida.txt"), implode(' ', $dichoDelPdf));

$seguidas = str_repeat('la tarde caía despacio ', 9) . '; ' . str_repeat('el barco salió del puerto ', 9) . '.';
comprobar('dos cláusulas seguidas no llevan «(…)» entre ellas: no se cortó nada',
    !str_contains((new ElectorDeOracion($esSaludos))->elegir($seguidas, $esSaludos->terminos('barco')), '; (…) el barco'));

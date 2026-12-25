<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: preguntas que empiezan con un saludo, el resumen de algo de dentro del libro, «Autor:» en medio de una obra, un PDF que se pasa a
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

$pideResumen = ['es' => ['resumen', 'Hola, dame un resumen', '¿De qué trata esta novela?', 'Resumen del libro, por favor'], 'en' => ['summary please'], 'fr' => ['Résumé du livre'],
    'pt' => ['resumo do livro'], 'it' => ['riassunto del libro'], 'de' => ['Zusammenfassung des Buches'], 'ru' => ['краткое содержание романа'], 'zh' => ['总结一下这本书'], 'ja' => ['あらすじを教えてください']];
$pideAlgo = ['es' => ['resumen de la carta', '¿de qué trata la carta?', 'dame un resumen de la carta'], 'en' => ['summary of the letter'], 'fr' => ['résumé de la lettre'],
    'pt' => ['resumo da carta'], 'it' => ['riassunto della lettera'], 'de' => ['Zusammenfassung des Briefes'], 'ru' => ['краткое содержание письма'], 'zh' => ['总结那封信'], 'ja' => ['要約：手紙']];
$malEntendidos = [];
foreach ([[$pideResumen, 'resumen'], [$pideAlgo, null]] as [$porIdioma, $esperado]) {
    foreach ($porIdioma as $codigo => $preguntas) {
        foreach ($preguntas as $p) {
            if (Intenciones::de(Idioma::cargar($codigo), $p) !== $esperado) {
                $malEntendidos[] = "$codigo: $p";
            }
        }
    }
}
comprobar('«resumen» y «resumen del libro» piden el del libro; «resumen de la carta» se busca, en los 9 idiomas', $malEntendidos === [], implode(' | ', $malEntendidos));
comprobar('«resumen de <título>» pide el del libro', str_contains($cuentoSaludado->responder('resumen de Las horas de Tomás'), 'trata sobre'));
comprobar('«resumen de la carta que recibió Tomás» se responde con la carta, y «resumen» no cuenta como palabra buscada',
    str_contains($cuentoSaludado->responder('resumen de la carta que recibió Tomás'), '[Capítulo 2: La carta]')
    && $cuentoSaludado->ideasParaBuscar('resumen de la carta') === $cuentoSaludado->ideasParaBuscar('la carta'));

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

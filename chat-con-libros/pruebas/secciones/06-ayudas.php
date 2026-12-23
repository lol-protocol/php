<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: las ayudas compartidas y los libros de Project Gutenberg.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Busqueda\Indice;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\CarpetaDeLibros;
use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;

echo "Ayudas compartidas (Lineas, CarpetaDeLibros::junto, Idioma::citar y coma, Indice::peso)\n";
comprobar('Lineas::utiles salta las líneas vacías, las de solo espacios y los comentarios, con cualquier salto de línea',
    Lineas::utiles("a\tb\r\n\r\n# nota\n   # otra\n  \nc\rd") === ["a\tb", 'c', 'd']);
comprobar('Lineas::de parte con \r\n, \n y \r', Lineas::de("a\r\nb\nc\rd") === ['a', 'b', 'c', 'd']);
comprobar('Lineas::filas parte cada línea útil en campos por tabulador, con un tope opcional', Lineas::filas("a\tb\tc\n# nota\n\nd\te") === [['a', 'b', 'c'], ['d', 'e']]
    && Lineas::filas("a\tb\tc", 2) === [['a', "b\tc"]]);
$tsvTemporal = carpeta_temporal('lineas') . '/datos.tsv';
file_put_contents($tsvTemporal, mb_convert_encoding("# comentario\nñandú\tvalor\n", 'Windows-1252', 'UTF-8'));
comprobar('Lineas::delArchivo y filasDelArchivo leen un archivo en cualquier codificación, y no dan nada si no se puede leer',
    Lineas::delArchivo($tsvTemporal) === ["ñandú\tvalor"] && Lineas::filasDelArchivo($tsvTemporal) === [['ñandú', 'valor']]
    && Lineas::delArchivo("$tsvTemporal.no") === [] && Lineas::filasDelArchivo("$tsvTemporal.no") === []);
comprobar('Normalizador::leer da el texto en UTF-8, y null si no hay archivo o es una carpeta', Normalizador::leer($tsvTemporal) === "# comentario\nñandú\tvalor\n"
    && Normalizador::leer("$tsvTemporal.no") === null && Normalizador::leer(dirname($tsvTemporal)) === null);
comprobar('Parafraseador::esEstilo acepta solo los dos estilos, de cualquier tipo', Parafraseador::esEstilo('moderno') && Parafraseador::esEstilo('original')
    && !Parafraseador::esEstilo('otro') && !Parafraseador::esEstilo(5) && !Parafraseador::esEstilo(null) && !Parafraseador::esEstilo(['moderno']));
$sale = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('require "' . $raiz . '/src/cargar.php"; ChatLibros\Consola\Consola::fallar("uno\n\n", 3);') . ' 2>&1 >/dev/null; echo "codigo=$?"');
comprobar('Consola::fallar escribe el mensaje en STDERR con un solo salto de línea y sale con el código dado', $sale === "uno\ncodigo=3\n", $sale);
$cvDeRuta = Biblioteca::conversadorDeRuta($raiz, "$raiz/datos/estaticos/ejemplos/muestra.txt");
comprobar('Biblioteca::conversadorDeRuta arma el conversador con su libro y sus sinónimos (mensaje → carta), también para una carpeta',
    $cvDeRuta->libro()->titulo === 'Las horas de Tomás' && str_contains($cvDeRuta->responder('¿qué decía el mensaje?'), '[Capítulo 2: La carta]')
    && count(Biblioteca::conversadorDeRuta($raiz, "$raiz/datos/estaticos/ejemplos/Obra de Elena Varela")->libro()->obras) === 2);
comprobar('CarpetaDeLibros::junto: «<libro>.<nombre>» junto a un archivo y «<nombre>» dentro de una carpeta',
    CarpetaDeLibros::junto('datos/dinamicos/mis-libros/Un libro.TXT', 'sinonimos.tsv') === 'datos/dinamicos/mis-libros/Un libro.sinonimos.tsv'
    && CarpetaDeLibros::junto('datos/dinamicos/mis-libros/otro.epub', 'modernizar.json') === 'datos/dinamicos/mis-libros/otro.modernizar.json'
    && CarpetaDeLibros::junto("$raiz/datos/estaticos/ejemplos/Obra de Elena Varela/", 'sinonimos.tsv') === "$raiz/datos/estaticos/ejemplos/Obra de Elena Varela/sinonimos.tsv");
comprobar('Idioma::citar usa las comillas del idioma y Idioma::coma no deja espacio en chino y japonés',
    Idioma::cargar('es')->citar('x') === '«x»' && Idioma::cargar('en')->citar('x') === '“x”'
    && str_ends_with(Idioma::cargar('es')->coma(), ' ') && !str_ends_with(Idioma::cargar('zh')->coma(), ' ') && !str_ends_with(Idioma::cargar('ja')->coma(), ' '));
$indicePesos = new Indice([['gato', 'perro'], ['gato', 'raton'], ['gato']]);
comprobar('Indice::peso da el idf de cada término: lo raro pesa más que lo común, y lo que no está no pesa',
    $indicePesos->peso('raton') > $indicePesos->peso('gato') && abs($indicePesos->peso('gato') - 1.0) < 1e-9 && $indicePesos->peso('nada') === null
    && abs($indicePesos->peso('perro') - (log(4 / 2) + 1.0)) < 1e-9);

echo "Libros de Project Gutenberg (src/Libros/Gutenberg.php, bin/preparar-gutenberg.php)\n";
$gutEn = "\xEF\xBB\xBFThe Project Gutenberg eBook of A Small Story\r\n\r\nTitle: A Small Story\r\nAuthor: Jane Doe\r\nLanguage: English\r\n\r\n*** START OF THE PROJECT GUTENBERG EBOOK A SMALL STORY ***\r\n\r\n"
    . "A SMALL STORY\r\n\r\nby Jane Doe\r\n\r\nCONTENTS\r\n\r\nCHAPTER I.   The Start\r\nCHAPTER II.  The Middle\r\nCHAPTER III. The End\r\n\r\n\r\n"
    . "CHAPTER I.\r\nThe Start\r\n\r\nThe old clockmaker opened his shop every morning at six.\r\nThe children laughed at him.\r\n\r\nHe did not mind at all.\r\n\r\n"
    . "II.\r\nThe Middle\r\n\r\nA letter arrived from the harbour in the middle of winter.\r\n\r\n"
    . "Chapter 3: The End\r\n\r\nHe took the first train on Tuesday.\r\n\r\n*** END OF THE PROJECT GUTENBERG EBOOK A SMALL STORY ***\r\n\r\nLicense: this text is not part of the book. Chapter 4 of the license.\r\n";
$r = Gutenberg::convertir($gutEn);
$libroG = Libro::desdeTexto($r['texto']);
comprobar('Gutenberg: título, autor e idioma salen del encabezado', $libroG->titulo === 'A Small Story' && $libroG->autor === 'Jane Doe' && $libroG->idioma === 'en');
comprobar('Gutenberg: tres capítulos, sin los del índice, y la portada y la licencia fuera', $r['capitulos'] === 3
    && array_values(array_unique(array_column($libroG->pasajes, 'capitulo'))) === ['CHAPTER I. The Start', 'II. The Middle', 'Chapter 3: The End']
    && !str_contains($r['texto'], 'CONTENTS') && !str_contains($r['texto'], 'License') && !str_contains($r['texto'], 'GUTENBERG'), json_encode($r, JSON_UNESCAPED_UNICODE) ?: '');
comprobar('Gutenberg: los párrafos quedan enteros (las líneas de un párrafo se unen)', $libroG->pasajes[0]['texto'] === 'The old clockmaker opened his shop every morning at six. The children laughed at him.'
    && count($libroG->pasajes) === 4);
comprobar('Gutenberg: un número romano solo en su línea abre un capítulo, con el título que le sigue', ($libroG->pasajes[2]['capitulo'] ?? '') === 'II. The Middle');
$gutEs = "Title: Un cuento\nAuthor: Ana Pérez\nLanguage: Spanish\n\n*** START OF THE PROJECT GUTENBERG EBOOK UN CUENTO ***\n\nCAPÍTULO PRIMERO\n\nEn el pueblo había un solo relojero, y se llamaba Tomás.\n\nCAPÍTULO SEGUNDO\n\nLlegó una carta en pleno invierno.\n\nCAPÍTULO TERCERO\n\nTomás tomó el tren del martes.\n\n*** END OF THE PROJECT GUTENBERG EBOOK UN CUENTO ***\n";
$rEs = Gutenberg::convertir($gutEs);
comprobar('Gutenberg: en español («CAPÍTULO PRIMERO») y con «Language: Spanish» → «Language: es»', $rEs['capitulos'] === 3 && str_contains($rEs['texto'], 'Language: es') && Libro::desdeTexto($rEs['texto'])->idioma === 'es');
$gutDe = "Title: Eine Geschichte\nAuthor: Hans Müller\nLanguage: German\n\n*** START OF THE PROJECT GUTENBERG EBOOK EINE GESCHICHTE ***\n\nKapitel 1\n\nDer alte Uhrmacher öffnete seinen Laden jeden Morgen.\n\nKapitel 2\n\nEin Brief kam aus dem Hafen.\n\nKapitel 3\n\nEr nahm den Zug.\n\n*** END OF THE PROJECT GUTENBERG EBOOK EINE GESCHICHTE ***\n";
comprobar('Gutenberg: en alemán («Kapitel 1»)', Gutenberg::convertir($gutDe)['capitulos'] === 3);
comprobar('Gutenberg: un archivo en Windows-1252 se lee bien', str_contains(Gutenberg::convertir(mb_convert_encoding($gutEs, 'Windows-1252', 'UTF-8'))['texto'], 'Ana Pérez'));
$titulado = Gutenberg::convertir("Title: The Life\n       of Robinson\n\nAuthor: Daniel\n    Release date: 1999\nLanguage: English, Spanish\n\n*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\nHi.\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***\n")['texto'];
comprobar('Gutenberg: un título de varias líneas queda entero, y de varios idiomas vale el primero', str_starts_with($titulado, "Title: The Life of Robinson\nAuthor: Daniel\nLanguage: en\n"), $titulado);
$sinMarcas = Gutenberg::convertir("Una línea suelta.\n\nOtra línea.\n");
comprobar('Gutenberg: sin las marcas de Gutenberg avisa y deja el texto; sin capítulos, avisa', count($sinMarcas['avisos']) >= 1 && $sinMarcas['capitulos'] === 0 && str_contains($sinMarcas['texto'], 'Otra línea.'));
comprobar('Gutenberg: una línea del cuerpo que parece un encabezado se avisa', count(Gutenberg::convertir("Title: T\n\n*** START OF THE PROJECT GUTENBERG EBOOK T ***\n\nCapítulo 1\n\nHola.\n\n# esto parece un título\n\nAdiós.\n\n*** END OF THE PROJECT GUTENBERG EBOOK T ***\n")['avisos']) >= 1);
$tmpG = carpeta_temporal('gutenberg') . '/libro.txt';
file_put_contents($tmpG, $gutEn);
$salidaCli = shell_exec('php ' . escapeshellarg("$raiz/bin/preparar-gutenberg.php") . ' ' . escapeshellarg($tmpG) . ' - 2>&1') ?? '';
comprobar('bin/preparar-gutenberg.php escribe el libro por la salida estándar con «-»', str_starts_with($salidaCli, "Title: A Small Story\nAuthor: Jane Doe\nLanguage: en\n") && str_contains($salidaCli, "# CHAPTER I. The Start\n"), mb_substr($salidaCli, 0, 200));
comprobar('Lineas::opciones parte por «|», y un valor vacío no da ninguna', Lineas::opciones('a|b||c') === ['a', 'b', '', 'c'] && Lineas::opciones('') === []);
comprobar('Normalizador::palabrasTalCual: en minúsculas, con acentos y sin quitar ninguna', Normalizador::palabrasTalCual('El Niño, y 3 ÁRBOLES.') === ['el', 'niño', 'y', 'árboles']);
$codigosDeSalida = [];
foreach (['vectores.php --mal', 'manifiesto.php --mal', 'medir.php no-existe.txt preguntas.tsv', 'generar-preguntas.php no-existe.txt'] as $orden) {
    exec(escapeshellarg(PHP_BINARY) . " $raiz/bin/$orden 2>&1", $salidaDeOrden, $codigosDeSalida[$orden]);
}
comprobar('los scripts salen con 2 si un argumento está mal y con 1 si el libro no se puede leer', array_values($codigosDeSalida) === [2, 2, 1, 1], json_encode($codigosDeSalida) ?: '');
$codigosDe = static fn (array $idiomas): array => array_map(static fn (Idioma $i): string => $i->codigo, $idiomas);
$cjk = $codigosDe(array_values(array_filter(Idioma::todos(), static fn (Idioma $i): bool => $i->esCjk())));
sort($cjk);
comprobar('Idioma::esCjk: solo el chino y el japonés', $cjk === ['ja', 'zh']);
comprobar('DetectorDeIdioma: unos ideogramas solos son chino, o el del libro si es japonés, y se traducen desde el otro',
    DetectorDeIdioma::detectar('山田太郎')->codigo === 'zh' && DetectorDeIdioma::detectar('山田太郎', Idioma::cargar('ja'))->codigo === 'ja'
    && $codigosDe(DetectorDeIdioma::candidatas('山田太郎', Idioma::cargar('es'))) === ['zh', 'ja'] && $codigosDe(DetectorDeIdioma::candidatas('山田太郎', Idioma::cargar('ja'))) === ['zh']);
$vistos = [];
comprobar('Libro::numerarRepetido: el primero va igual y los que se repiten llevan su número', array_map(static function (string $c) use (&$vistos): string {
    return Libro::numerarRepetido($c, $vistos);
}, ['I', 'II', 'I', 'I']) === ['I', 'II', 'I · 2', 'I · 3']);

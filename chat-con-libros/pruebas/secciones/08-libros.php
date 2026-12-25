<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: EPUB, colecciones, Biblioteca, codificaciones y opciones de la terminal.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Chat\Conversador;
use ChatLibros\Estilo\Parafraseador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Epub;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\XhtmlAPasajes;
use ChatLibros\Texto\Codificacion;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Normalizador;
use ChatLibros\Texto\Sinonimos;
use ChatLibros\Web\Api;

echo "EPUB (archivos de prueba armados al vuelo: no hay ningún libro real en el repo)\n";

$tmp = carpeta_temporal('epub');

if (!Epub::disponible()) {
    comprobar('las extensiones zip y dom están (la CI las instala con setup-php)', false, 'faltan zip o dom: no se pudo probar el lector de EPUB');
} else {
    $contenedor = '<?xml version="1.0"?><container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/></rootfiles></container>';
    $xhtml = static fn (string $cuerpo): string => '<?xml version="1.0" encoding="utf-8"?><html xmlns="http://www.w3.org/1999/xhtml"><head><title>x</title><style>p{color:red}</style></head><body>' . $cuerpo . '</body></html>';
    $cap1 = $xhtml('<h1>Capítulo 1</h1><p>El relojero&nbsp;Tomás vivía en Arenal, un pueblo con una plaza y una fuente, y desde su ventana se oía el reloj de la torre cada hora.</p>'
        . '<script>alert("no")</script><p>Corto.</p><p>Otro corto.</p><div><p>Dentro de un div, con &aacute;rbol y &mdash; raya.</p></div>');
    $cap2 = $xhtml('<h2>La carta</h2><p>Llegó una carta en pleno invierno, con sello de un puerto del sur, y era de Lucía, la hermana menor de Tomás, a quien no había visto en doce años.</p><p>Tercera.</p>');
    $opf3 = '<?xml version="1.0"?><package xmlns="http://www.idpf.org/2007/opf" version="3.0"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>Las horas de Tomás (EPUB)</dc:title><dc:creator>Elena Varela</dc:creator><dc:creator>Otra Persona</dc:creator></metadata>'
        . '<manifest><item id="nav" href="nav.xhtml" media-type="application/xhtml+xml" properties="nav"/><item id="c1" href="cap1.xhtml" media-type="application/xhtml+xml"/><item id="c2" href="texto/cap2.xhtml" media-type="application/xhtml+xml"/>'
        . '<item id="ap" href="apendice.xhtml" media-type="application/xhtml+xml"/><item id="falta" href="no-esta.xhtml" media-type="application/xhtml+xml"/><item id="img" href="x.png" media-type="image/png"/></manifest>'
        . '<spine><itemref idref="nav"/><itemref idref="c1"/><itemref idref="falta"/><itemref idref="c2"/><itemref idref="ap" linear="no"/></spine></package>';
    $nav = '<?xml version="1.0"?><html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops"><body><nav epub:type="toc"><ol><li><a href="cap1.xhtml">Capítulo 1: El relojero</a></li><li><a href="texto/cap2.xhtml#inicio">La carta</a></li><li><a href="../../etc/passwd">Fuera</a></li></ol></nav></body></html>';
    $armar = static function (string $ruta, array $entradas) use ($contenedor): void {
        $zip = new \ZipArchive();
        $zip->open($ruta, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->addFromString('META-INF/container.xml', $contenedor);
        foreach ($entradas as $nombre => $contenido) {
            $zip->addFromString($nombre, $contenido);
        }
        $zip->close();
    };
    $armar("$tmp/libro3.epub", [
        'OEBPS/content.opf' => $opf3, 'OEBPS/nav.xhtml' => $nav, 'OEBPS/cap1.xhtml' => $cap1,
        'OEBPS/texto/cap2.xhtml' => $cap2, 'OEBPS/apendice.xhtml' => $xhtml('<p>Esto es un apéndice no lineal.</p>'),
    ]);
    $e3 = Epub::desdeArchivo("$tmp/libro3.epub");
    $textos3 = array_column($e3->pasajes, 'texto');
    comprobar('EPUB 3: título y autores salen de los metadatos', $e3->titulo === 'Las horas de Tomás (EPUB)' && $e3->autor === 'Elena Varela, Otra Persona');
    comprobar('EPUB 3: el capítulo sale de la tabla de contenido (nav) y manda sobre el encabezado que contiene',
        ($e3->pasajes[0]['capitulo'] ?? '') === 'Capítulo 1: El relojero' && ($e3->pasajes[count($e3->pasajes) - 1]['capitulo'] ?? '') === 'La carta');
    comprobar('EPUB 3: los encabezados no son pasajes; la nav, el apéndice no lineal y el archivo ausente se saltan',
        !in_array('Capítulo 1', $textos3, true) && !str_contains(implode(' ', $textos3), 'apéndice') && !str_contains(implode(' ', $textos3), 'Capítulo 1: El relojero') && count($e3->pasajes) === 2, (string) count($e3->pasajes));
    $armar("$tmp/partes.epub", [
        'OEBPS/content.opf' => $opf3, 'OEBPS/cap1.xhtml' => $xhtml('<h2>Parte 1</h2><h3>I</h3><p>Uno.</p><h3>II</h3><p>Dos.</p>'),
        'OEBPS/texto/cap2.xhtml' => $xhtml('<h2>Parte 2</h2><h3>I</h3><p>Tres.</p>'),
    ]);
    comprobar('EPUB: los capítulos con la misma etiqueta en partes distintas no se funden', array_column(Epub::desdeArchivo("$tmp/partes.epub")->pasajes, 'capitulo') === ['I', 'II', 'I · 2']);
    comprobar('EPUB 3: el espacio duro y las entidades de HTML pasan a texto', str_contains($textos3[0] ?? '', 'El relojero Tomás vivía') && str_contains($textos3[0] ?? '', 'árbol y — raya'));
    comprobar('EPUB 3: no se cuela el script ni el estilo', !str_contains(implode(' ', $textos3), 'alert') && !str_contains(implode(' ', $textos3), 'color'));
    comprobar('EPUB 3: los párrafos cortos se unen con el que sigue, dentro de su capítulo', str_contains($textos3[0] ?? '', 'Corto. Otro corto.')
        && str_ends_with($textos3[1] ?? '', 'Tercera.'));
    $navConPaginas = str_replace('</body>', '<nav epub:type="page-list"><a href="cap1.xhtml#p1">1</a><a href="texto/cap2.xhtml#p2">27</a></nav></body>',
        '<html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops"><body><nav epub:type="toc"><a href="cap1.xhtml">Capítulo 1: El relojero</a></nav></body></html>');
    $armar("$tmp/paginas.epub", ['OEBPS/content.opf' => $opf3, 'OEBPS/nav.xhtml' => $navConPaginas, 'OEBPS/cap1.xhtml' => $cap1, 'OEBPS/texto/cap2.xhtml' => $xhtml('<p>Sin encabezado.</p>')]);
    comprobar('EPUB 3: un número de la lista de páginas no se toma como título de capítulo',
        array_values(array_unique(array_column(Epub::desdeArchivo("$tmp/paginas.epub")->pasajes, 'capitulo'))) === ['Capítulo 1: El relojero', 'Sección 2']);
    comprobar('resolver: un enlace que es solo un #fragmento no apunta a ningún archivo', Epub::resolver('OEBPS', '#nota') === null);
    // El idioma de un EPUB: el que dice dc:language, o el que se detecta por el texto.
    $opfIdioma = static fn (string $lengua): string => '<?xml version="1.0"?><package xmlns="http://www.idpf.org/2007/opf" version="2.0"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>The Clockmaker</dc:title><dc:creator>Jane Doe</dc:creator>'
        . ($lengua !== '' ? "<dc:language>$lengua</dc:language>" : '') . '</metadata><manifest><item id="c1" href="c1.xhtml" media-type="application/xhtml+xml"/></manifest><spine><itemref idref="c1"/></spine></package>';
    $capEn = $xhtml('<h1>Chapter 1</h1><p>The old clockmaker opened his shop every morning at six, and the children laughed at him because he talked to the clocks in the village.</p>');
    $epubEnIdioma = static fn (string $archivo, string $lengua) => $armar("$tmp/$archivo.epub", ['OEBPS/content.opf' => $opfIdioma($lengua), 'OEBPS/c1.xhtml' => $capEn]);
    $epubEnIdioma('en-gb', 'en-GB');
    $epubEnIdioma('sin-lengua', '');
    $epubEnIdioma('lengua-rara', 'tlh');
    comprobar('EPUB: el idioma sale de dc:language («en-GB» → en)', Epub::desdeArchivo("$tmp/en-gb.epub")->idioma === 'en');
    comprobar('EPUB: sin dc:language, o con un idioma sin perfil, se detecta por el texto', Epub::desdeArchivo("$tmp/sin-lengua.epub")->idioma === 'en' && Epub::desdeArchivo("$tmp/lengua-rara.epub")->idioma === 'en');
    $armar("$tmp/sin-capitulos.epub", ['OEBPS/content.opf' => $opfIdioma(''), 'OEBPS/c1.xhtml' => str_replace('<h1>Chapter 1</h1>', '', $capEn)]);
    comprobar('EPUB: una sección sin título se numera en el idioma del libro, aunque haya que detectarlo',
        array_column(Epub::desdeArchivo("$tmp/sin-capitulos.epub")->pasajes, 'capitulo') === ['Section 1']);
    comprobar('EPUB: sin autor ni título, los valores por defecto son del idioma', Epub::desdeArchivo("$tmp/en-gb.epub")->titulo === 'The Clockmaker'
        && Libro::armar('', '', [['capitulo' => 'x', 'texto' => 'The old man walked slowly to the harbour and the children laughed at him.']])->autor === 'unknown author');
    comprobar('un EPUB en inglés se contesta en inglés', str_starts_with((new Conversador(Epub::desdeArchivo("$tmp/en-gb.epub")))->responder('Who wrote this book?'), '“The Clockmaker” was written by Jane Doe'));
    comprobar('una cita de un EPUB dice su capítulo', str_contains((new Conversador($e3))->responder('la carta de la hermana'), '[La carta]'));

    $opf2 = '<?xml version="1.0"?><package xmlns="http://www.idpf.org/2007/opf" version="2.0"><metadata xmlns:dc="http://purl.org/dc/elements/1.1/"><dc:title>Libro viejo</dc:title></metadata>'
        . '<manifest><item id="ncx" href="toc.ncx" media-type="application/x-dtbncx+xml"/><item id="c1" href="c1.html" media-type="application/xhtml+xml"/><item id="c2" href="c2.html" media-type="application/xhtml+xml"/><item id="c3" href="c3.html" media-type="text/html"/></manifest>'
        . '<spine toc="ncx"><itemref idref="c1"/><itemref idref="c2"/><itemref idref="c3"/></spine></package>';
    $ncx = '<?xml version="1.0"?><ncx xmlns="http://www.daisy.org/z3986/2005/ncx/"><navMap><navPoint id="a"><navLabel><text>Primera parte</text></navLabel><content src="c1.html"/></navPoint></navMap></ncx>';
    $armar("$tmp/libro2.epub", [
        'OEBPS/content.opf' => $opf2, 'OEBPS/toc.ncx' => $ncx,
        'OEBPS/c1.html' => $xhtml('<p>Texto de la primera parte, con bastantes palabras para que sea un pasaje por sí solo y no se una con nada más allá de él.</p>'),
        'OEBPS/c2.html' => $xhtml('<h1>Un título propio</h1><p>Texto de la segunda, también bastante largo, sin entrada en la tabla de contenido y con su propio encabezado arriba de todo.</p>'),
        'OEBPS/c3.html' => $xhtml('<p>Texto de la tercera, sin tabla de contenido ni encabezado, y también lo bastante largo para quedar como un pasaje aparte del resto.</p>'),
    ]);
    $e2 = Epub::desdeArchivo("$tmp/libro2.epub");
    comprobar('EPUB 2: el capítulo sale de la NCX; sin ella, del primer encabezado; sin nada, «Sección N»',
        array_column($e2->pasajes, 'capitulo') === ['Primera parte', 'Un título propio', 'Sección 3'], json_encode(array_column($e2->pasajes, 'capitulo')) ?: '');
    comprobar('sin dc:creator, el autor es el genérico', $e2->autor === Libro::AUTOR_POR_DEFECTO);

    comprobar('resolver: quita el #fragmento, decodifica y normaliza', Epub::resolver('OEBPS', 'a/../b.xhtml#x') === 'OEBPS/b.xhtml' && Epub::resolver('OEBPS', '%41.xhtml') === 'OEBPS/A.xhtml'
        && Epub::resolver('OEBPS', '/abs.xhtml') === 'abs.xhtml');
    comprobar('resolver: no se sale del zip ni sigue URL', Epub::resolver('', '../x') === null && Epub::resolver('OEBPS', '../../etc/passwd') === null
        && Epub::resolver('OEBPS', 'http://evil/x') === null && Epub::resolver('OEBPS', 'file:///etc/passwd') === null && Epub::resolver('OEBPS', '') === null);

    // Una entrada que declara un tamaño enorme se salta; el resto del libro se lee.
    $grande = $xhtml('<p>' . str_repeat('a', Epub::MAX_ENTRADA + 10) . '</p>');
    $armar("$tmp/grande.epub", [
        'OEBPS/content.opf' => str_replace('<item id="c3" href="c3.html" media-type="text/html"/>', '', str_replace('<itemref idref="c3"/>', '', $opf2)),
        'OEBPS/toc.ncx' => $ncx, 'OEBPS/c1.html' => $xhtml('<p>Texto de la primera parte, con bastantes palabras para que sea un pasaje por sí solo y no se una con nada.</p>'),
        'OEBPS/c2.html' => $grande,
    ]);
    comprobar('una entrada más grande que MAX_ENTRADA se salta y el resto se lee', count(Epub::desdeArchivo("$tmp/grande.epub")->pasajes) === 1);

    $conDrm = ['OEBPS/content.opf' => $opf3, 'OEBPS/nav.xhtml' => $nav, 'OEBPS/cap1.xhtml' => $cap1, 'OEBPS/texto/cap2.xhtml' => $cap2];
    $armar("$tmp/drm.epub", $conDrm + ['META-INF/encryption.xml' => '<encryption xmlns="urn:oasis:names:tc:opendocument:xmlns:container" xmlns:enc="http://www.w3.org/2001/04/xmlenc#"><enc:EncryptedData><enc:EncryptionMethod Algorithm="http://www.w3.org/2001/04/xmlenc#aes128-cbc"/></enc:EncryptedData></encryption>']);
    $mensaje = '';
    try {
        Epub::desdeArchivo("$tmp/drm.epub");
    } catch (\RuntimeException $e) {
        $mensaje = $e->getMessage();
    }
    comprobar('un EPUB con DRM se rechaza diciendo por qué', str_contains($mensaje, 'DRM'));
    $armar("$tmp/fuentes.epub", $conDrm + ['META-INF/encryption.xml' => '<encryption xmlns="urn:oasis:names:tc:opendocument:xmlns:container" xmlns:enc="http://www.w3.org/2001/04/xmlenc#"><enc:EncryptedData><enc:EncryptionMethod Algorithm="http://www.idpf.org/2008/embedding"/></enc:EncryptedData></encryption>']);
    comprobar('la ofuscación de fuentes no es DRM: el texto se lee', count(Epub::desdeArchivo("$tmp/fuentes.epub")->pasajes) === 2);

    file_put_contents("$tmp/no-es-zip.epub", 'esto no es un zip');
    $armar("$tmp/sin-opf.epub", []);
    $rechazados = 0; // no llamarlo $fallos: es el contador global de comprobar()
    foreach (["$tmp/no-es-zip.epub", "$tmp/sin-opf.epub", "$tmp/no-existe.epub"] as $malo) {
        try {
            Epub::desdeArchivo($malo);
        } catch (\RuntimeException) {
            $rechazados++;
        }
    }
    comprobar('un archivo que no es EPUB, uno sin paquete y uno inexistente dan error claro, no un aviso de PHP', $rechazados === 3);
    comprobar('Libro::desdeArchivo manda los .epub al lector de EPUB', Libro::desdeArchivo("$tmp/libro3.epub")->titulo === 'Las horas de Tomás (EPUB)');
}

echo "Colecciones y Biblioteca\n";
$a = new Libro('Libro A', 'Autora Uno', [['capitulo' => 'Cap 1: x', 'texto' => 'Texto de A.']]);
$b = new Libro('Libro B', 'Autora Dos', [['capitulo' => 'Cap 1', 'texto' => 'Texto de B.']]);
$c = new Libro('Libro C', Libro::AUTOR_POR_DEFECTO, []);
$col = Libro::coleccion('Mi colección', [$a, $b]);
comprobar('una colección antepone el título del libro al capítulo de cada pasaje', array_column($col->pasajes, 'capitulo') === ['Libro A — Cap 1: x', 'Libro B — Cap 1']
    && $col->obras === ['Libro A', 'Libro B'] && $col->titulo === 'Mi colección');
comprobar('el autor de una colección: uno, varios («A y B»), ninguno', Libro::coleccion('x', [$a])->autor === 'Autora Uno' && $col->autor === 'Autora Uno y Autora Dos'
    && Libro::coleccion('x', [$c])->autor === Libro::AUTOR_POR_DEFECTO
    && Libro::coleccion('x', [new Libro('1', 'A', []), new Libro('2', 'B', []), new Libro('3', 'C', []), new Libro('4', 'D', [])])->autor === 'varios autores');
comprobar('un libro suelto no tiene obras', $libro->obras === []);

$cc = new Conversador($col);
comprobar('una colección dice cómo se llama y qué libros reúne', $cc->responder('¿cómo se llama?') === 'Esta colección se llama «Mi colección» y reúne: «Libro A» y «Libro B».');
comprobar('el resumen de una colección cuenta sus libros', str_contains($cc->responder('de qué trata'), 'reúne 2 libros: «Libro A» y «Libro B»'));

$raizTmp = "$tmp/raiz";
crear_arbol($raizTmp, [
    'datos/estaticos/ejemplos/suelto.txt' => "Título: Suelto\n\nUn párrafo del libro suelto sobre un faro.",
    'datos/estaticos/ejemplos/Dos cuentos/uno.txt' => "Título: Uno\nAutor: X\n\nUn cuento sobre un naranjo.",
    'datos/estaticos/ejemplos/Dos cuentos/dos.txt' => "Título: Dos\nAutor: X\n\nOtro cuento sobre una balsa y su río.",
    'datos/estaticos/ejemplos/Dos cuentos/sinonimos.tsv' => "naranjo, cítrico\n",
    'datos/estaticos/ejemplos/Dos cuentos/leeme.md' => 'no es un libro',
    'datos/estaticos/ejemplos/.oculto.txt' => 'oculto',
    'datos/estaticos/ejemplos/Vacia/nota.md' => 'sin libros',
    'datos/estaticos/ejemplos/.oculta/' => '',
]);
$biblio = new Biblioteca($raizTmp);
comprobar('la biblioteca lista archivos y colecciones (primero archivos), sin ocultos ni carpetas sin libros, y sin avisos si falta datos/dinamicos/mis-libros/',
    $biblio->ids() === ['datos/estaticos/ejemplos/suelto.txt', 'datos/estaticos/ejemplos/Dos cuentos'], json_encode($biblio->ids()) ?: '');
$colT = $biblio->cargar('datos/estaticos/ejemplos/Dos cuentos');
comprobar('cargar una carpeta arma la colección (título = nombre de la carpeta, con mayúscula inicial)', $colT->titulo === 'Dos cuentos' && $colT->obras === ['Dos', 'Uno'] && $colT->autor === 'X');
$libroEnA = Libro::desdeTexto("Title: The Raft\nAuthor: Jane Doe\n\nThe old fisherman pushed the raft into the river every morning, and the children watched him from the bridge.");
$libroEnB = Libro::desdeTexto("Title: The Garden\nAuthor: John Roe\n\nThe garden behind the house was full of orange trees, and nobody remembered who had planted them.");
$colEn = Libro::coleccion('Jane and John', [$libroEnA, $libroEnB]);
$cvEn = new Conversador($colEn);
comprobar('una colección en inglés: idioma, autores y mensajes en inglés', $colEn->idioma === 'en' && $colEn->autor === 'Jane Doe and John Roe'
    && $cvEn->responder('What is the book called?') === 'This collection is called “Jane and John” and brings together: “The Raft” and “The Garden”.', $colEn->autor . ' | ' . $cvEn->responder('What is the book called?'));
comprobar('una colección en inglés: el resumen dice cuántos libros reúne', str_contains($cvEn->responder('What is it about?'), 'brings together 2 books: “The Raft” and “The Garden”.'));
$colZh = Libro::coleccion('合集', [Libro::desdeTexto("标题：钟\n作者：李\n\n老钟表匠每天早上六点开门。孩子们嘲笑他，因为他会对着钟说话。"), Libro::desdeTexto("标题：信\n作者：王\n\n一个冬天的日子，港口寄来一封信。信上说他的妹妹病了。")]);
comprobar('una colección en chino: los títulos van entre 《》 y se unen con 、 y 和', (new Conversador($colZh))->responder('这本书叫什么名字？') === '这个合集叫《合集》，包括：《钟》和《信》。', (new Conversador($colZh))->responder('这本书叫什么名字？'));
comprobar('los sinónimos de una colección salen de su sinonimos.tsv', (new Conversador($colT, $biblio->sinonimos('datos/estaticos/ejemplos/Dos cuentos', $colT)))->pasajesPara('un cítrico') !== []
    && (new Conversador($colT, Sinonimos::desdeArchivos([])))->pasajesPara('un cítrico') === []);
comprobar('Biblioteca::cargarRuta acepta un archivo suelto', Biblioteca::cargarRuta("$raizTmp/datos/estaticos/ejemplos/suelto.txt")->titulo === 'Suelto');
$sinCarpeta = new Biblioteca("$tmp/no-hay-nada");
comprobar('una raíz sin datos/estaticos/ejemplos/ ni datos/dinamicos/mis-libros/ da una lista vacía, sin avisos', $sinCarpeta->ids() === []);

echo "Molde de pregunta y etiquetas de colección\n";
comprobar('«pasó», «sucedió», «hizo»… (el molde de la pregunta) no cuentan como palabras de búsqueda', Normalizador::palabras('¿Qué pasó, sucedió u ocurrió? ¿Qué hizo? Lo que pasa y hace.') === []
    && Normalizador::palabras('¿Qué pasó con el naranjo?') === ['naranjo']);
comprobar('la presentación de una cita de una colección lleva el libro y el capítulo entre comillas', (new Parafraseador(Idioma::cargar('es')))
    ->presentacion('¿Quién es?', 'La balsa — Capítulo 2: El pescador', Idioma::cargar('es')) === 'De eso habla «La balsa — Capítulo 2»:');

echo "La obra de ejemplo (datos/estaticos/ejemplos/Obra de Elena Varela) por la API y la terminal\n";
$api2 = new Api($raiz);
$lista2 = $api2->manejar('GET', 'libros', ['host' => 'localhost'], '')['cuerpo']['libros'];
$entrada = array_values(array_filter($lista2, static fn (array $l): bool => $l['id'] === 'datos/estaticos/ejemplos/Obra de Elena Varela'))[0] ?? [];
comprobar('la lista dice que la obra es una colección de 2 libros', ($entrada['libros'] ?? 0) === 2 && ($entrada['titulo'] ?? '') === 'Obra de Elena Varela' && ($entrada['pasajes'] ?? 0) === 12);
$pedirObra = static fn (string $pregunta): array => $pedir($api2, $buenas, ['libro' => 'datos/estaticos/ejemplos/Obra de Elena Varela', 'pregunta' => $pregunta]);
$r = $pedirObra('¿Quién ayudó al pescador?');
comprobar('una pregunta a la colección cita el libro y el capítulo de donde sale', $r['codigo'] === 200 && str_contains($r['cuerpo']['texto'], '[La balsa — Capítulo 2: El pescador]'));
$r = $pedirObra('el naranjo');
comprobar('y distingue entre los libros de la colección', str_contains($r['cuerpo']['texto'], '[El jardín de la señora Ibarra — Capítulo') && !str_contains($r['cuerpo']['texto'], 'La balsa'));
$r = $pedirObra('¿Qué pasó con el naranjo?');
comprobar('«¿qué pasó con el naranjo?» va al jardín y no al pasaje que dice «pasó una hora»', str_contains($r['cuerpo']['texto'], '[El jardín de la señora Ibarra — Capítulo') && !str_contains($r['cuerpo']['texto'], 'La balsa'));
$r = $pedirObra('¿Qué decía el mensaje?');
comprobar('lo que no está en ninguno de los libros se dice', str_starts_with($r['cuerpo']['texto'], 'No encuentro eso'));
comprobar('un archivo de dentro de una colección no es un id válido', $pedir($api2, $buenas, ['libro' => 'datos/estaticos/ejemplos/Obra de Elena Varela/la-balsa.txt', 'pregunta' => 'x'])['codigo'] === 404);

crear_arbol("$tmp/raiz2", ['datos/estaticos/ejemplos/roto.epub' => 'esto no es un zip', 'datos/estaticos/ejemplos/bueno.txt' => "Título: Bueno\n\nUn párrafo."]);
$api3 = new Api("$tmp/raiz2");
$l3 = $api3->manejar('GET', 'libros', ['host' => 'localhost'], '');
comprobar('un EPUB ilegible no tumba la lista: aparece con su motivo', $l3['codigo'] === 200 && count($l3['cuerpo']['libros']) === 2
    && isset(array_values(array_filter($l3['cuerpo']['libros'], static fn (array $l): bool => $l['id'] === 'datos/estaticos/ejemplos/roto.epub'))[0]['error']));
crear_arbol("$tmp/raiz2", [
    'datos/estaticos/ejemplos/antiguo.txt' => "Título: Antiguo\nIdioma: es\n\n" . str_repeat("Un párrafo.\n\n", 1000),
    'datos/estaticos/ejemplos/antiguo.modernizar.json' => $tablaDeEjemplo = (string) file_get_contents("$raiz/pruebas/datos/modernizar-ejemplo.json"),
    'datos/estaticos/ejemplos/corto.txt' => "Título: Corto\n\nUn párrafo.",
    'datos/estaticos/ejemplos/corto.modernizar.json' => $tablaDeEjemplo,
]);
$l4 = (new Api("$tmp/raiz2"))->manejar('GET', 'libros', ['host' => 'localhost'], '')['cuerpo']['libros'];
$estilosPorId = array_column($l4, 'estilos', 'id');
comprobar('un libro con <libro>.modernizar.json lo dice (estilos: true) y uno sin tabla no', ($estilosPorId['datos/estaticos/ejemplos/antiguo.txt'] ?? null) === true && ($estilosPorId['datos/estaticos/ejemplos/bueno.txt'] ?? null) === false);
comprobar('un libro corto con tabla no ofrece estilos: se cita tal cual, y la casilla de la web no haría nada', ($estilosPorId['datos/estaticos/ejemplos/corto.txt'] ?? null) === false);
$r = $pedir($api3, $buenas, ['libro' => 'datos/estaticos/ejemplos/roto.epub', 'pregunta' => 'hola']);
comprobar('preguntarle a un EPUB ilegible es 422 con el motivo, no un error de PHP', $r['codigo'] === 422 && str_contains($r['cuerpo']['error'], 'No se pudo leer'));

$salida = (string) shell_exec('printf %s ' . escapeshellarg("¿cómo se llama?\n¿Quién ayudó al pescador?\n") . ' | ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/chat.php") . ' ' . escapeshellarg("$raiz/datos/estaticos/ejemplos/Obra de Elena Varela") . ' 2>&1');
comprobar('bin/chat.php acepta una carpeta de libros', str_contains($salida, '2 libros, 12 pasajes') && str_contains($salida, 'reúne: «El jardín de la señora Ibarra» y «La balsa»')
    && str_contains($salida, '[La balsa — Capítulo 2: El pescador]'));
$salida = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/chat.php") . ' ' . escapeshellarg("$tmp/no-existe") . ' 2>&1; echo "codigo=$?"');
comprobar('bin/chat.php con una ruta que no existe sale con error claro', str_contains($salida, 'No encuentro el libro') && str_contains($salida, 'codigo=1'));


echo "Codificación del archivo, orden de los libros y opciones de la terminal\n";
$tmp3 = carpeta_temporal('codificacion');
$original = "Título: El año del señor\nAutor: José Ñandú\n\n# Capítulo 1: La niñez\n\nLa señora cantó una canción en la montaña, bajo el cielo azul.\n";
$codificaciones = [
    'UTF-8' => $original,
    'UTF-8 con marca' => "\xEF\xBB\xBF" . $original,
    'Windows-1252' => mb_convert_encoding($original, 'Windows-1252', 'UTF-8'),
    'UTF-16 LE' => "\xFF\xFE" . mb_convert_encoding($original, 'UTF-16LE', 'UTF-8'),
    'UTF-16 BE' => "\xFE\xFF" . mb_convert_encoding($original, 'UTF-16BE', 'UTF-8'),
];
foreach ($codificaciones as $nombre => $bytes) {
    file_put_contents("$tmp3/libro.txt", $bytes);
    $leido = Libro::desdeArchivo("$tmp3/libro.txt");
    comprobar("un .txt en $nombre se lee bien (título, autor y texto con ñ y acentos)", $leido->titulo === 'El año del señor' && $leido->autor === 'José Ñandú'
        && count($leido->pasajes) === 1 && str_contains($leido->pasajes[0]['texto'], 'La señora cantó una canción en la montaña'), $leido->titulo . ' | ' . $leido->autor);
}
$chinoTradicional = '他們在這個城裏住了十年，從來沒有見過那樣的大雪。她說：「我們的鐘不走了。」';
foreach (['Windows-1251' => 'ru', 'KOI8-R' => 'ru', 'CP866' => 'ru', 'GB18030' => 'zh', 'CP950' => '', 'SJIS-win' => 'ja', 'EUC-JP' => 'ja'] as $codificacion => $codigo) {
    $texto = $codigo === '' ? $chinoTradicional : (string) file_get_contents("$raiz/datos/estaticos/ejemplos/muestra-$codigo.txt");
    $viejo = mb_convert_encoding($texto, $codificacion, 'UTF-8');
    comprobar("un .txt viejo en $codificacion se reconoce por sus letras", Codificacion::detectar($viejo) === $codificacion && Normalizador::aUtf8($viejo) === mb_convert_encoding($viejo, 'UTF-8', $codificacion), Codificacion::detectar($viejo));
}
foreach (['es' => '', 'fr' => '-fr', 'pt' => '-pt', 'it' => '-it', 'de' => '-de', 'en' => '-en'] as $codigo => $sufijo) {
    $viejo = mb_convert_encoding((string) file_get_contents("$raiz/datos/estaticos/ejemplos/muestra$sufijo.txt"), 'Windows-1252', 'UTF-8');
    comprobar("un .txt en Windows-1252 ($codigo) no se confunde con uno ruso, chino o japonés", Codificacion::detectar($viejo) === 'Windows-1252');
}
comprobar('unos pocos signos seguidos no son otra escritura', Codificacion::detectar("\x97\xBFQu\xE9 \xAB\x85\xBB, \xC9l?") === 'Windows-1252' && Codificacion::detectar('') === 'Windows-1252');
$sano = str_repeat('El niño soñó. ', 10);
comprobar('un byte dañado no estropea un .txt en UTF-8, ni que esté cortado al final', Normalizador::aUtf8($sano . "a\xE9\xE9 b\xC3") === $sano . "a\u{FFFD} b\u{FFFD}");
comprobar('un .txt en UTF-16 sin marca se lee igual, y un nulo suelto no lo confunde', Normalizador::aUtf8(mb_convert_encoding('Привет, мир. El año', 'UTF-16LE', 'UTF-8')) === 'Привет, мир. El año'
    && Normalizador::aUtf8(mb_convert_encoding($original, 'UTF-16BE', 'UTF-8')) === $original && Normalizador::aUtf8($original . "\0") === $original . "\0");
if (trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n -r "echo (int) extension_loaded(\'mbstring\');"')) === '0') {
    comprobar('sin mbstring, el chat dice qué instalar en vez de fallar', str_starts_with((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -n ' . escapeshellarg("$raiz/bin/chat.php") . ' 2>&1'), 'Falta la extensión mbstring'));
}
comprobar('Normalizador::aUtf8 no convierte dos veces un UTF-8 válido', Normalizador::aUtf8('año señor') === 'año señor' && Normalizador::aUtf8('') === '');
file_put_contents("$tmp3/sin.tsv", mb_convert_encoding("épocas, tiempos\n", 'Windows-1252', 'UTF-8'));
comprobar('un archivo de sinónimos en Windows-1252 también se lee', Sinonimos::desdeArchivos("$tmp3/sin.tsv")->expandir(['epoca']) === ['epoca', 'tiempo']);

crear_arbol("$tmp3/orden", array_fill_keys(
    ['datos/estaticos/ejemplos/banana.txt', 'datos/estaticos/ejemplos/Zorro.txt', 'datos/estaticos/ejemplos/apple.txt', 'datos/estaticos/ejemplos/Árbol.txt', 'datos/estaticos/ejemplos/Mango.txt', 'datos/estaticos/ejemplos/libro 10.txt', 'datos/estaticos/ejemplos/libro 2.txt'],
    "Título: x\n\nUn párrafo.",
));
comprobar('los libros salen en orden alfabético: sin distinguir mayúsculas ni acentos, y «libro 2» antes que «libro 10»',
    array_map('basename', (new Biblioteca("$tmp3/orden"))->ids()) === ['apple.txt', 'Árbol.txt', 'banana.txt', 'libro 2.txt', 'libro 10.txt', 'Mango.txt', 'Zorro.txt']);

$correr = static fn (string $argumentos, string $entrada = "salir\n"): string => (string) shell_exec(
    'printf %s ' . escapeshellarg($entrada) . ' | ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/chat.php") . " $argumentos 2>&1; echo \"codigo=\$?\"",
);
$muestra = escapeshellarg("$raiz/datos/estaticos/ejemplos/muestra.txt");
$s = $correr('--ai');
comprobar('una opción mal escrita lo dice y muestra el uso, en vez de «no encuentro el libro: --ai»', str_contains($s, 'Opción desconocida: --ai')
    && str_contains($s, 'Uso: php bin/chat.php') && str_contains($s, 'codigo=1') && !str_contains($s, 'No encuentro el libro'));
$s = $correr('--ayuda');
comprobar('--ayuda y -h muestran el uso y salen bien', str_contains($s, 'Uso: php bin/chat.php') && str_contains($s, '--estilo=original') && str_contains($s, 'codigo=0')
    && str_contains($correr('-h'), 'codigo=0'));
$s = $correr('--estilo');
comprobar('--estilo sin valor dice cuál le falta', str_contains($s, '--estilo necesita un valor') && str_contains($s, 'codigo=1'));
comprobar('dos libros a la vez es un error claro, no se ignora el segundo', str_contains($correr("$muestra $muestra"), 'Solo se acepta un libro') && str_contains($correr("$muestra $muestra"), 'codigo=1'));
$s = $correr("-- $muestra");
comprobar('«--» deja pasar una ruta que empieza con «-» y los libros normales siguen funcionando', str_contains($s, 'Las horas de Tomás') && str_contains($s, 'codigo=0'));

$textos = static fn (string $html): array => array_column(XhtmlAPasajes::pasajes("<html><body>$html</body></html>", null), 'texto');
comprobar('XHTML: un <br> separa las palabras en vez de pegarlas (verso uno<br/>verso dos)',
    $textos('<p>verso uno<br/>verso dos<br />verso tres</p>') === ['verso uno verso dos verso tres']
    && $textos('<div>línea<br/>otra</div><p><span>a<br/>b</span></p>') === ['línea otra', 'a b']);
comprobar('XHTML: el script, el estilo, el MathML y el SVG dentro de un párrafo no suman su texto',
    $textos('<p>Texto <script>var x=1;</script>fin <math><mi>x</mi></math> ok <svg><title>dibujo</title></svg><style>p{}</style>listo</p>') === ['Texto fin ok listo']);

$ilustrado = XhtmlAPasajes::pasajes('<html><body><h2><span class="caption">I hope Mr. Bingley will like it.</span><br/>CHAPTER II.</h2><p>R. BENNET was among the earliest.</p><h2>“On the Stairs.” CHAPTERXXVII.</h2><p>Otra.</p></body></html>', null, 1);
comprobar('EPUB ilustrado: el pie de una ilustración no se pega al título del capítulo (también «CHAPTERXXVII»)',
    array_column($ilustrado, 'capitulo') === ['CHAPTER II.', 'CHAPTER XXVII.'], json_encode(array_column($ilustrado, 'capitulo')) ?: '');
comprobar('EPUB ilustrado: un título que ya es un título (todo mayúsculas, sin pie) no se toca',
    XhtmlAPasajes::sinPieDeIlustracion('BOOK I CHAPTER 1') === 'BOOK I CHAPTER 1' && XhtmlAPasajes::sinPieDeIlustracion('CHAPTER IV.') === 'CHAPTER IV.'
    && XhtmlAPasajes::sinPieDeIlustracion('Chapter I. The Beginning') === 'Chapter I. The Beginning');
comprobar('EPUB ilustrado: se limpia también en otros idiomas',
    XhtmlAPasajes::sinPieDeIlustracion('Un pie de página. CAPÍTULO 12') === 'CAPÍTULO 12' && XhtmlAPasajes::sinPieDeIlustracion('Eine Bildunterschrift. KAPITEL V.') === 'KAPITEL V.');

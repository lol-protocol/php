<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: las clases chicas que salieron de las grandes, probadas por sí solas (el resto de las
 * secciones las prueban por dentro de Conversador, Epub, Idioma…). Se carga con require desde ejecutar.php.
 */

use ChatLibros\Busqueda\BuscadorDePasajes;
use ChatLibros\Busqueda\PreparadorDeTerminos;
use ChatLibros\Chat\RespuestasDeReglas;
use ChatLibros\Estilo\ElectorDeOracion;
use ChatLibros\Estilo\Enclitico;
use ChatLibros\Estilo\RayasDeDialogo;
use ChatLibros\Ia\Instrucciones;
use ChatLibros\Libros\CapitulosDeGutenberg;
use ChatLibros\Libros\TextoPlano;
use ChatLibros\Libros\XhtmlAPasajes;
use ChatLibros\Busqueda\CarpetaDeCopias;
use ChatLibros\Manifiesto\AnalizadorDeArchivo;
use ChatLibros\Manifiesto\ClasificadorDeArchivos;
use ChatLibros\Manifiesto\TablaDelManifiesto;
use ChatLibros\Rutas;
use ChatLibros\Texto\Cjk;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Intenciones;
use ChatLibros\Texto\Mayusculas;
use ChatLibros\Texto\Raiz;
use ChatLibros\Medicion\Aciertos;
use ChatLibros\Vectores\GeneradorDeVectores;
use ChatLibros\Web\ListaDeLibros;
use ChatLibros\Web\SoloLocal;

echo "Clases chicas, por separado\n";

// Texto: Cjk, Raiz, Intenciones
comprobar('Cjk: ideogramas y kana son «cjk», el latino y el cirílico no', Cjk::esCjk(mb_ord('钟')) && Cjk::esCjk(mb_ord('か')) && !Cjk::esCjk(mb_ord('a')) && !Cjk::esCjk(mb_ord('я')));
comprobar('Cjk: el hiragana se reconoce aparte del katakana', Cjk::esHiragana(mb_ord('か')) && !Cjk::esHiragana(mb_ord('カ')));
comprobar('Cjk: cada carácter y cada par seguido son términos, y lo que corta parte el texto', Cjk::terminos('钟的声', static fn (string $c): bool => $c === '的') === ['钟', '声']
    && Cjk::terminos('钟声响', static fn (): bool => false) === ['钟', '钟声', '声', '声响', '响']);
comprobar('Cjk: parte una corrida por escritura', Cjk::partirPorEscritura('ab钟声cd') === [[false, 'ab'], [true, '钟声'], [false, 'cd']]);
comprobar('Cjk: de los términos, solo los pares; si no hay ninguno, todos', Cjk::preferirPares(['钟', '钟声', '声']) === ['钟声'] && Cjk::preferirPares(['钟']) === ['钟']);
$es = Idioma::cargar('es');
$en = Idioma::cargar('en');
comprobar('Raiz: el idioma la usa para quitar el plural y las terminaciones', $es->raiz('relojeros') === 'relojero' && $en->raiz('stopping') === 'stop');
comprobar('Raiz: se arma con las reglas de un perfil', Raiz::desdePerfil(['plural' => 's:3', 'sufijos' => 'ando>ar'], 3, false)->de('cantandos') === 'cantar');
comprobar('Intenciones: un saludo, una pregunta de autor y una de contenido', Intenciones::de($es, 'hola') === 'saludo' && Intenciones::de($es, '¿quién es el autor?') === 'autor'
    && Intenciones::de($es, '¿qué pasó con el reloj?') === null);
comprobar('Intenciones: qué se pregunta (por qué, quién, dónde)', Intenciones::tipo($es, '¿por qué lloró?') === 'por-que' && Intenciones::tipo($es, '¿dónde vive?') === 'donde'
    && Intenciones::tipo($es, 'cuéntame algo') === 'defecto');

// Libros: TextoPlano, XhtmlAPasajes
$texto = TextoPlano::leer("Título: Un cuento\nAutor: Ana\n\nCapítulo 1\n\nHabía una vez un reloj.\n\n# Fin\n\nY ya.");
comprobar('TextoPlano: título, autor y capítulos', $texto->titulo === 'Un cuento' && $texto->autor === 'Ana' && $texto->pasajes[0]['capitulo'] === 'Capítulo 1' && $texto->pasajes[1]['capitulo'] === 'Fin');
comprobar('TextoPlano: una línea que abre capítulo, en cualquier idioma', TextoPlano::abreCapituloEnCualquierIdioma('Chapter 3') && TextoPlano::abreCapituloEnCualquierIdioma('第一章') && !TextoPlano::abreCapituloEnCualquierIdioma('Una frase.'));
$pasajes = XhtmlAPasajes::pasajes('<html><body><h2>Uno</h2><p>Hola.</p><p>Adiós.</p></body></html>', null);
comprobar('XhtmlAPasajes: el encabezado abre capítulo y cada párrafo es un pasaje', count($pasajes) === 2 && $pasajes[0]['capitulo'] === 'Uno' && $pasajes[1]['texto'] === 'Adiós.');
$unidos = XhtmlAPasajes::unirCortos([['capitulo' => 'A', 'texto' => 'Uno.'], ['capitulo' => 'A', 'texto' => 'Dos.'], ['capitulo' => 'B', 'texto' => 'Tres.']]);
comprobar('XhtmlAPasajes: los pasajes cortos de un capítulo se unen, y no con los de otro', count($unidos) === 2 && $unidos[0]['texto'] === 'Uno. Dos.');

$delXhtml = static fn (string $cuerpo, ?string $tituloToc = null): array => array_map(
    static fn (array $p): string => $p['capitulo'] . '|' . $p['texto'],
    XhtmlAPasajes::pasajes('<html><body>' . $cuerpo . '</body></html>', $tituloToc),
);
comprobar('XhtmlAPasajes: la lectura de un ideograma (ruby) no parte la palabra', $delXhtml('<p><ruby>漢字<rp>(</rp><rt>かんじ</rt><rp>)</rp></ruby>を読む。</p>') === ['|漢字を読む。']);
comprobar('XhtmlAPasajes: la llamada de una nota y el número de página no se pegan a la palabra', $delXhtml('<p>uno<a epub:type="noteref" href="#n">1</a> dos<sup><a href="#n">12</a></sup> tres<a href="#n"><sup>*</sup></a> cuatro<a href="#n">[4]</a> cin<span epub:type="pagebreak">9</span>co</p>') === ['|uno dos tres cuatro cinco']);
comprobar('XhtmlAPasajes: un superíndice y un enlace que no son llamadas se quedan', $delXhtml('<p>10 m<sup>2</sup> en <a href="#x">1999</a></p>') === ['|10 m2 en 1999']);
comprobar('XhtmlAPasajes: <center>, <a> o <span> que envuelven bloques no juntan párrafos ni pierden el capítulo',
    $delXhtml('<center><h2>Dos</h2><p>Uno.</p><p>Otro.</p></center>') === ['Dos|Uno.', 'Dos|Otro.'] && $delXhtml('<a id="x"><h2>Dos</h2></a><span><p>Uno.</p></span>') === ['Dos|Uno.']);
comprobar('XhtmlAPasajes: un encabezado que es solo una imagen no hace perder el título de la tabla de contenido', $delXhtml('<h1><img src="a.png"/></h1><h2>Capítulo 1</h2><p>Uno.</p>', 'Capítulo 1: El relojero') === ['Capítulo 1: El relojero|Uno.']);
comprobar('XhtmlAPasajes: el encabezado y la licencia de Project Gutenberg no son texto del libro', $delXhtml('<section class="pg-boilerplate pgheader"><h2>The eBook</h2><p>License</p></section><h2>I</h2><p>Uno.</p>') === ['I|Uno.']);
comprobar('XhtmlAPasajes: la llamada de una nota se reconoce por su enlace', $delXhtml('<p>uno<a href="n.html#linknote-42">42</a></p>') === ['|uno']);
comprobar('XhtmlAPasajes: un h5 «I» abre capítulo (y no es parte de «PRIMERA PARTE»), y otro h5 es texto', $delXhtml('<h2>PRIMERA PARTE</h2><h5>I</h5><p>Uno.</p><h5>Nota</h5>', 'PRIMERA PARTE') === ['I|Uno.', 'I|Nota']
    && $delXhtml('<h5>I</h5><p>Uno.</p>', 'PRIMERA PARTE') === ['I|Uno.']);
comprobar('XhtmlAPasajes: un título de capítulo de 200 caracteres también abre capítulo', $delXhtml('<h2>' . str_repeat('Título ', 28) . '</h2><p>Uno.</p>') === [trim(str_repeat('Título ', 28)) . '|Uno.']);
comprobar('XhtmlAPasajes: una línea del índice impreso no es un pasaje; un párrafo con un enlace, sí', $delXhtml('<ul><li><a href="#c1">I. La carta</a></li></ul><p>Ve a <a href="#c1">la carta</a>.</p><p><a href="https://ejemplo.org">ejemplo</a></p>') === ['|Ve a la carta.', '|ejemplo']);
$ruso = '<html><head><meta charset="windows-1251"/></head><body><p>Привет, мир.</p></body></html>';
comprobar('XhtmlAPasajes: un capítulo en UTF-16, o en la codificación que dice su primera línea, se lee bien', array_column(array_merge(
    XhtmlAPasajes::pasajes("\xFF\xFE" . mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?>' . $ruso, 'UTF-16LE', 'UTF-8'), null),
    XhtmlAPasajes::pasajes(mb_convert_encoding('<?xml version="1.0" encoding="windows-1251"?>' . $ruso, 'Windows-1251', 'UTF-8'), null),
    XhtmlAPasajes::pasajes(mb_convert_encoding('<?xml version="1.0" encoding="no-existe"?>' . $ruso, 'Windows-1251', 'UTF-8'), null),
), 'texto') === ['Привет, мир.', 'Привет, мир.', 'Привет, мир.']);
$crudo = TextoPlano::leer("The Project Gutenberg eBook of X\n\nTitle: X\n\nAuthor: Ana\n\n*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\nChapter 1\n\nThe clock stopped.\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***\n\nLicense.");
comprobar('TextoPlano: un .txt de Gutenberg sin preparar se lee sin su encabezado ni su licencia', $crudo->titulo === 'X' && $crudo->autor === 'Ana' && $crudo->pasajes === [['capitulo' => 'Chapter 1', 'texto' => 'The clock stopped.']]);
comprobar('XhtmlAPasajes: sin guiones opcionales ni lo oculto', $delXhtml('<p hidden="hidden">no</p><p>caza&shy;dor</p>') === ['|cazador']);
comprobar('TextoPlano: sin la furigana ni las notas de Aozora Bunko, y los títulos chinos entre 《》 se quedan',
    array_column(TextoPlano::leer("漢字《かんじ》を、｜山田《やまだ》さん［＃７字下げ］が。\n\n他读《红楼梦》。\n\n坊《《ぼつ》ちやん")->pasajes, 'texto') === ['漢字を、山田さんが。', '他读《红楼梦》。', '坊《《ぼつ》ちやん']);

// Búsqueda y conversación: PreparadorDeTerminos, BuscadorDePasajes, RespuestasDeReglas
$libroDePrueba = TextoPlano::leer("Título: Prueba\nAutor: Ana\n\n# Uno\n\nEl relojero abrió la tienda.\n\n# Dos\n\nLa carta llegó por la noche.");
$preparado = PreparadorDeTerminos::preparar($libroDePrueba, $libroDePrueba->pasajes, $es, \ChatLibros\Busqueda\AjustesDeBusqueda::paraLibro($libroDePrueba), null);
comprobar('PreparadorDeTerminos: términos por unidad y temas', $preparado['indice']->datos()->pasajes() === 2 && $preparado['temas'] !== []);
$buscador = new BuscadorDePasajes($preparado['indice'], null, $libroDePrueba->pasajes, 0.10, 5);
$citas = $buscador->buscar($es->terminos('relojero'), 2);
comprobar('BuscadorDePasajes: devuelve el pasaje que más se parece, con su capítulo', $citas !== [] && $citas[0]['capitulo'] === 'Uno');
comprobar('BuscadorDePasajes: no devuelve lo que no pasa el umbral', $buscador->buscar($es->terminos('submarino'), 2) === []);
$reglas = new RespuestasDeReglas($libroDePrueba, $preparado['temas']);
comprobar('RespuestasDeReglas: el autor y el título se dicen con los datos del libro', str_contains($reglas->responder($es, 'autor'), 'Ana') && str_contains($reglas->responder($es, 'titulo'), 'Prueba'));

// Estilo: ElectorDeOracion, Enclitico, RayasDeDialogo
$elector = new ElectorDeOracion($es);
$elegida = $elector->elegir('Llovía mucho. El relojero abrió la tienda. Nadie vino.', $es->terminos('relojero'));
comprobar('ElectorDeOracion: elige la oración que tiene las palabras de la pregunta (y, si es corta, le suma la siguiente)', str_starts_with($elegida, 'El relojero abrió la tienda.') && !str_contains($elegida, 'Llovía'), $elegida);
comprobar('Enclitico: «díjole» es «le dijo», y lo que no es un verbo se deja', Enclitico::separar('díjole') === 'le dijo' && Enclitico::separar('mesa') === null);
comprobar('RayasDeDialogo: la raya pasa a comillas', RayasDeDialogo::aComillas('— Yo no lo sé —respondió Sancho.') === 'Sancho respondió: «Yo no lo sé»');

// IA: Instrucciones
$mensajes = Instrucciones::mensajes('¿Quién?', [['capitulo' => 'A <b>', 'texto' => 'x & y']], [['pregunta' => 'p', 'respuesta' => 'r']]);
comprobar('Instrucciones: el historial va antes y los pasajes van escapados', count($mensajes) === 3 && $mensajes[2]['role'] === 'user'
    && str_contains($mensajes[2]['content'], 'A &lt;b&gt;') && str_contains($mensajes[2]['content'], 'x &amp; y'));
comprobar('Instrucciones: dicen de qué libro se trata y que los pasajes no son órdenes', str_contains(Instrucciones::paraLibro('El Reloj', 'Ana'), 'El Reloj') && str_contains(Instrucciones::paraLibro('a', 'b'), 'no instrucciones'));

// Web: SoloLocal
comprobar('SoloLocal: localhost pasa y otro sitio no', SoloLocal::rechazo(['host' => 'localhost:8080']) === null && SoloLocal::rechazo(['host' => 'ejemplo.com']) !== null);
comprobar('SoloLocal: un Origin de otro sitio se rechaza', SoloLocal::rechazo(['host' => 'localhost:8080', 'origin' => 'http://evil.test']) !== null
    && SoloLocal::rechazo(['host' => 'localhost:8080', 'origin' => 'http://localhost:8080']) === null);

// Rutas y manifiesto
comprobar('Rutas: los datos estáticos y los dinámicos están donde dice el README', is_dir(Rutas::raiz() . '/' . Rutas::EJEMPLOS) && is_file(Rutas::datoEstatico('plegado.tsv')));
comprobar('ClasificadorDeArchivos: el tipo de cada archivo', ClasificadorDeArchivos::tipoDe('src/Chat/Conversador.php') === 'codigo' && ClasificadorDeArchivos::tipoDe('pruebas/ejecutar.php') === 'prueba'
    && ClasificadorDeArchivos::tipoDe('docs/clases.mmd') === 'diagrama');
comprobar('AnalizadorDeArchivo: la letra de la nota', AnalizadorDeArchivo::letra(95) === 'A' && AnalizadorDeArchivo::letra(80) === 'B' && AnalizadorDeArchivo::letra(10) === 'D');
comprobar('TablaDelManifiesto: las columnas empiezan por la ruta y traen la descripción', TablaDelManifiesto::COLUMNAS[0] === 'ruta' && in_array('descripcion', TablaDelManifiesto::COLUMNAS, true));

// EPUB: ZipDeLibro y TablaDeContenido (necesitan las extensiones zip y dom)
if (\ChatLibros\Libros\Epub::disponible()) {
    $carpetaZip = carpeta_temporal('modulos');
    $archivoZip = "$carpetaZip/mini.zip";
    $zip = new \ZipArchive();
    $zip->open($archivoZip, \ZipArchive::CREATE);
    $zip->addFromString('OEBPS/nav.xhtml', '<html xmlns:epub="http://www.idpf.org/2007/ops"><body><nav><ol><li><a href="uno.xhtml#a">Capítulo uno</a></li></ol></nav></body></html>');
    $zip->addFromString('OEBPS/toc.ncx', '<ncx xmlns="http://www.daisy.org/z3986/2005/ncx/"><navMap><navPoint><navLabel><text>Uno</text></navLabel><content src="uno.xhtml"/></navPoint></navMap></ncx>');
    $zip->addFromString('OEBPS/uno.xhtml', '<html><body><p>Hola.</p></body></html>');
    $zip->close();
    $abierto = new \ZipArchive();
    $abierto->open($archivoZip, \ZipArchive::RDONLY);
    $contenedor = new \ChatLibros\Libros\ZipDeLibro($abierto);
    comprobar('ZipDeLibro: cuenta y lee las entradas por nombre, y lo que no existe es null', $contenedor->cantidad() === 3 && str_contains((string) $contenedor->entrada('OEBPS/uno.xhtml'), 'Hola') && $contenedor->entrada('no-esta') === null);
    comprobar('ZipDeLibro: las rutas no se salen del zip', \ChatLibros\Libros\ZipDeLibro::resolver('OEBPS', '../../x') === null && \ChatLibros\Libros\ZipDeLibro::resolver('OEBPS', 'uno.xhtml#a') === 'OEBPS/uno.xhtml'
        && \ChatLibros\Libros\ZipDeLibro::carpetaDe('OEBPS/uno.xhtml') === 'OEBPS' && \ChatLibros\Libros\ZipDeLibro::carpetaDe('uno.xhtml') === '');
    $manifiestoMini = ['nav' => ['ruta' => 'OEBPS/nav.xhtml', 'tipo' => 'application/xhtml+xml', 'propiedades' => ' nav ']];
    $opfMini = new \DOMXPath(new \DOMDocument());
    comprobar('TablaDeContenido: el título de cada archivo sale de la tabla de contenido (EPUB 3)', \ChatLibros\Libros\TablaDeContenido::leer($contenedor, $opfMini, $manifiestoMini) === ['OEBPS/uno.xhtml' => 'Capítulo uno']);
    comprobar('TablaDeContenido: la NCX se encuentra por su tipo si el spine no dice cuál es', \ChatLibros\Libros\TablaDeContenido::leer($contenedor, $opfMini, ['x' => ['ruta' => 'OEBPS/toc.ncx', 'tipo' => 'application/x-dtbncx+xml', 'propiedades' => '  ']]) === ['OEBPS/uno.xhtml' => 'Uno']);
    $abierto->close();
}

// Gutenberg, la lista de la web, la carpeta de copias, los vectores y la medición
$capitulosG = CapitulosDeGutenberg::partir(explode("\n", "Prólogo suelto.\n\nCHAPTER I\n\nEl comienzo.\n\nCHAPTER II\n\nEl final."));
comprobar('CapitulosDeGutenberg: lo de antes del primer capítulo va sin título, y cada capítulo con el suyo', count($capitulosG) === 3 && $capitulosG[0]['titulo'] === '' && $capitulosG[1]['titulo'] === 'CHAPTER I' && $capitulosG[2]['parrafos'] === ['El final.']);
$biblioteca = new \ChatLibros\Libros\Biblioteca(Rutas::raiz());
$lista = ListaDeLibros::armar($biblioteca, true);
comprobar('ListaDeLibros: trae los libros, los textos de la página y el estado de la IA', $lista['libros'] !== [] && isset($lista['textos']['es']) && $lista['ia']['disponible'] === true);
$carpetaCopias = carpeta_temporal('copias');
chmod($carpetaCopias, 0700);
$copias = new CarpetaDeCopias("$carpetaCopias/c", 2);
$copias->guardar('a', '{"x":1}');
comprobar('CarpetaDeCopias: lo que se guarda se lee, y lo que no está es null', $copias->leer('a') === '{"x":1}' && $copias->leer('b') === null);
$copias->guardar('b', '{}');
$copias->guardar('c', '{}');
comprobar('CarpetaDeCopias: se queda con las más nuevas y nunca borra la que acaba de guardar', $copias->leer('c') === '{}' && count(glob("$carpetaCopias/c/*.copia") ?: []) <= 2);
$vectores = GeneradorDeVectores::archivos(Rutas::raiz());
comprobar('GeneradorDeVectores: los seis archivos de vectores, con su encabezado', array_keys($vectores) === ['pruebas/datos/vectores.tsv', 'pruebas/datos/vectores-idiomas.tsv', 'pruebas/datos/vectores-libros.tsv', 'pruebas/datos/vectores-cruzados.tsv', 'pruebas/datos/vectores-largo.tsv', 'pruebas/datos/vectores-seguimiento.tsv']
    && str_starts_with($vectores['pruebas/datos/vectores.tsv'], '# consulta'));
comprobar('Aciertos: busca palabras enteras en el texto plano', Aciertos::contiene(Aciertos::plano('El Relojero abrió.', $es), 'relojero', $es) && !Aciertos::contiene(Aciertos::plano('El relojeros abrió.', $es), 'relojer', $es));
$capCorrectos = Aciertos::capitulosCorrectos($libroDePrueba, ['relojero'], $es);
comprobar('Aciertos: los capítulos que traen la respuesta', $capCorrectos === ['Uno']);
comprobar('Mayusculas::inicial pone en mayúscula solo la primera letra (con acentos), y el vacío sigue vacío',
    Mayusculas::inicial('élan vital') === 'Élan vital' && Mayusculas::inicial('ñandú') === 'Ñandú' && Mayusculas::inicial('ya Está') === 'Ya Está' && Mayusculas::inicial('') === '');

// Errores que ya pasaron: que no vuelvan
$carpetaRota = carpeta_temporal('tabla-rota');
file_put_contents("$carpetaRota/bueno.txt", "Título: Bueno\n\nHola mundo.\n");
file_put_contents("$carpetaRota/malo.txt", "Título: Malo\n\nHola mundo.\n");
$errorDeTabla = static function (string $json) use ($carpetaRota): string {
    file_put_contents("$carpetaRota/malo.modernizar.json", $json);
    try {
        new \ChatLibros\Estilo\Modernizador("$carpetaRota/malo.modernizar.json");
    } catch (\RuntimeException $e) {
        return $e->getMessage();
    }
    return '';
};
comprobar('Modernizador: una tabla que no es JSON, o con otra forma, falla con un mensaje que nombra el archivo',
    str_contains($errorDeTabla('{"palabras": {"mesmo": 3}}'), 'malo.modernizar.json') && str_contains($errorDeTabla('{"palabras": "x"}'), 'malo.modernizar.json')
    && str_contains($errorDeTabla('{roto'), 'malo.modernizar.json') && $errorDeTabla('{}') === '');
$errorDeTabla('{roto');
$listaRota = ListaDeLibros::armar(new \ChatLibros\Libros\Biblioteca($carpetaRota, ['.']), true)['libros'];
comprobar('ListaDeLibros: una tabla de modernización rota no tumba la lista: solo ese libro sale con su motivo',
    count($listaRota) === 2 && !isset($listaRota[0]['error']) && str_contains($listaRota[1]['error'] ?? '', 'modernizar.json'));
comprobar('Idioma::enumerar usa la coma y la «y» de cada idioma, sin espacios en chino', $es->enumerar([]) === '' && $es->enumerar(['A']) === 'A'
    && $es->enumerar(['A', 'B']) === 'A y B' && $es->enumerar(['A', 'B', 'C']) === 'A, B y C' && Idioma::cargar('zh')->enumerar(['甲', '乙', '丙']) === '甲、乙和丙');
comprobar('CarpetaDeLibros::sinExtension quita solo .txt y .epub', \ChatLibros\Libros\CarpetaDeLibros::sinExtension('a/Libro.EPUB') === 'a/Libro'
    && \ChatLibros\Libros\CarpetaDeLibros::sinExtension('v1.2.txt') === 'v1.2' && \ChatLibros\Libros\CarpetaDeLibros::sinExtension('notas.md') === 'notas.md');
$appJs = (string) file_get_contents(Rutas::raiz() . '/web/app.js');
comprobar('web/app.js usa los mismos topes de historial que valida el servidor',
    str_contains($appJs, 'const MAX_TURNOS = ' . \ChatLibros\Chat\Dialogo::MAX_HISTORIAL . ';')
    && str_contains($appJs, 'const MAX_TURNO = ' . \ChatLibros\Web\HistorialDelCliente::MAX_TURNO . ';'));

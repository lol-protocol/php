<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: los perfiles de idioma, la detección y las respuestas en cada idioma.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Busqueda\Indice;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\DetectorDeIdioma;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;

echo "Idiomas (perfiles, plegado, detección: datos/estaticos/idiomas/*.tsv)\n";
comprobar('hay un perfil para cada uno de los 9 idiomas y uno genérico', count(Idioma::todos()) === 9 && Idioma::porCodigo('und') !== null
    && array_map(static fn (Idioma $i): string => $i->codigo, Idioma::todos()) === Idioma::CODIGOS);
comprobar('un código sin perfil da el genérico, y uno que no es un código, null', Idioma::cargar('fi')->codigo === 'und' && Idioma::porCodigo('../etc') === null && Idioma::porCodigo('') === null);
comprobar('plegar quita las marcas de todas las lenguas con alfabeto latino', Normalizador::texto('Ñandú, Straße, Łódź, ångström, ø, œuvre, İ') === 'nandu, strasse, lodz, angstrom, o, oeuvre, i̇'
    || Normalizador::texto('Ñandú, Straße, Łódź, ångström, ø, œuvre') === 'nandu, strasse, lodz, angstrom, o, oeuvre');
comprobar('plegar une la forma compuesta y la descompuesta de una letra', Normalizador::texto("cafe\u{0301}") === Normalizador::texto("caf\u{00E9}") && Normalizador::texto("caf\u{00E9}") === 'cafe');
comprobar('plegar pliega la ё rusa a е y deja la й', Normalizador::texto('Ёлка и ЙОГУРТ') === 'елка и йогурт');
comprobar('plegar no toca el chino ni el japonés', Normalizador::texto('钟表匠 トマス') === '钟表匠 トマス');
$por = static fn (string $codigo, string $texto): array => Idioma::cargar($codigo)->terminos($texto);
comprobar('es: plural y terminaciones, como siempre', $por('es', 'los relojeros esperaban claramente') === ['relojero', 'esper', 'clara']);
comprobar('en: plural, -ed, -ing, -ies y consonante doble', $por('en', 'stopped running stories walking boxes') === ['stop', 'run', 'story', 'walk', 'box'], json_encode($por('en', 'stopped running stories walking boxes')) ?: '');
comprobar('en: no quita demasiado a una palabra corta', $por('en', 'king sing bed') === ['king', 'sing', 'bed']);
comprobar('fr: la elisión («l\'horloger») y las palabras vacías', $por('fr', 'l\'horloger et les horloges') === ['horlog', 'horlog']);
comprobar('de: ß, umlauts y composición', $por('de', 'Die Straße über den Häusern') === ['strass', 'haus'], json_encode($por('de', 'Die Straße über den Häusern'), JSON_UNESCAPED_UNICODE) ?: '');
comprobar('ru: reflexivos y -л de pasado dan la misma raíz', $por('ru', 'останавливались останавливаются') === ['останавлива', 'останавлива'] && $por('ru', 'причал причала') === ['прича', 'прича']);
comprobar('zh: caracteres y pares de caracteres, cortando en las palabras vacías', $por('zh', '信上说了什么') === ['信', '上', '上说', '说'] || $por('zh', '信上说了什么') === ['信', '信上', '上', '上说', '说'], json_encode($por('zh', '信上说了什么'), JSON_UNESCAPED_UNICODE) ?: '');
comprobar('zh: las palabras latinas y las cifras dentro del texto se conservan', $por('zh', 'Tomás 在 2024 年') === ['tomas', '2024', '年'], json_encode($por('zh', 'Tomás 在 2024 年'), JSON_UNESCAPED_UNICODE) ?: '');
comprobar('ja: el hiragana corta el texto y el katakana se indexa', $por('ja', '手紙の内容') === ['手', '手紙', '紙', '内', '内容', '容'] && in_array('コン', $por('ja', 'コンピューター'), true));
comprobar('un idioma sin perfil (und) tokeniza letras Unicode y no quita nada más', $por('und', 'Ukkoset kävelivät hiljaa') === ['ukkoset', 'kavelivat', 'hiljaa']);
comprobar('tokeniza el cirílico y el griego (letras Unicode), no solo a-z', Idioma::generico()->palabras('Привет, мир! Γεια σου') === ['привет', 'мир', 'γεια', 'σου']);
$detectar = static fn (string $f): string => DetectorDeIdioma::detectar((string) file_get_contents("$raiz/datos/estaticos/ejemplos/$f"))->codigo;
$detectados = [];
foreach (Idioma::CODIGOS as $codigo) {
    $detectados[$codigo] = $detectar($codigo === 'es' ? 'muestra.txt' : "muestra-$codigo.txt");
}
comprobar('detecta el idioma de cada cuento de ejemplo', $detectados === array_combine(Idioma::CODIGOS, Idioma::CODIGOS), json_encode($detectados) ?: '');
comprobar('un texto en un idioma sin perfil, o vacío, es «und»', DetectorDeIdioma::detectar('Ukkoset kävelivät hiljaa satamaan, ja lapset nauroivat kelloseppä Tomásille.')->codigo === 'und'
    && DetectorDeIdioma::detectar('')->codigo === 'und' && DetectorDeIdioma::detectar('1234 5678 --- !!!')->codigo === 'und');
comprobar('detecta aunque el texto sea corto', DetectorDeIdioma::detectar('Where was the sister and what did she write in her letter?')->codigo === 'en'
    && DetectorDeIdioma::detectar('Où était la sœur et que disait-elle dans sa lettre ?')->codigo === 'fr');

echo "Libro en cada idioma\n";
$libroEn = Libro::desdeTexto("Title: A\nAuthor: B\n\n# Chapter 1: One\n\nThe old man walked slowly to the harbour and the children laughed at him.\n\nChapter 2\n\nShe was ill and did not want to come back to the village.");
comprobar('en: título, autor y capítulos con las palabras del idioma', $libroEn->titulo === 'A' && $libroEn->autor === 'B' && $libroEn->idioma === 'en'
    && array_column($libroEn->pasajes, 'capitulo') === ['Chapter 1: One', 'Chapter 2']);
$libroFr = Libro::desdeTexto("Titre : L'horloger\nAuteur : J. D.\n\nChapitre 1\n\nLe vieil horloger ouvrait sa boutique chaque matin et les enfants se moquaient de lui.");
comprobar('fr: acepta el espacio antes de los dos puntos', $libroFr->titulo === "L'horloger" && $libroFr->autor === 'J. D.' && $libroFr->idioma === 'fr' && $libroFr->pasajes[0]['capitulo'] === 'Chapitre 1');
$libroZh = Libro::desdeTexto("标题：钟\n作者：李\n\n第一章：商店\n\n老钟表匠每天早上六点开门。孩子们嘲笑他，因为他会对着钟说话。\n\n第2章 信\n\n一个冬天的日子，港口寄来一封信。");
comprobar('zh: dos puntos de ancho completo y «第一章»', $libroZh->titulo === '钟' && $libroZh->autor === '李' && $libroZh->idioma === 'zh'
    && array_column($libroZh->pasajes, 'capitulo') === ['第一章：商店', '第2章 信']);
comprobar('«Idioma:» manda sobre la detección, y uno que no existe se ignora', Libro::desdeTexto("Idioma: fr\n\nThe old man walked slowly.")->idioma === 'fr'
    && Libro::desdeTexto("Language: klingon\n\nThe old man walked slowly to the harbour and the children laughed at him.")->idioma === 'en');
comprobar('sin título ni autor, los valores por defecto son del idioma del libro', Libro::desdeTexto('The old man walked slowly to the harbour and the children laughed at him.')->titulo === 'Untitled book'
    && Libro::desdeTexto('Der alte Uhrmacher öffnete seinen Laden jeden Morgen und die Kinder lachten über ihn.')->autor === 'unbekannter Autor');
comprobar('lo que va antes del primer capítulo se cita en el idioma del libro', Libro::desdeTexto('The old man walked slowly to the harbour and the children laughed at him.')->pasajes[0]['capitulo'] === 'Beginning'
    && Libro::desdeTexto("Idioma: ja\n\n老人は港へ歩いた。")->pasajes[0]['capitulo'] === '冒頭');
comprobar('todos los perfiles traen «sin-capitulo» y «seccion», con su {n}', array_filter([Idioma::generico(), ...Idioma::todos()],
    static fn (Idioma $i): bool => $i->mensaje('sin-capitulo') === '' || !str_contains($i->mensaje('seccion'), '{n}')) === []);
comprobar('una frase que empieza como «Capítulo.» o «Chapters» no abre un capítulo', count(Libro::desdeTexto("Capítulo. Y así se hizo.\n\nChapters of the old book were lost in the village for years and years.")->pasajes) === 2
    && Libro::desdeTexto("Capítulo. Y así se hizo.")->pasajes[0]['capitulo'] === 'Inicio');
$muestras = [];
foreach (Idioma::CODIGOS as $codigo) {
    $muestras[$codigo] = Libro::desdeArchivo("$raiz/datos/estaticos/ejemplos/" . ($codigo === 'es' ? 'muestra.txt' : "muestra-$codigo.txt"));
}
comprobar('cada cuento tiene 10 pasajes en 3 capítulos y su idioma', count(array_filter($muestras, static fn (Libro $l, string $codigo): bool => count($l->pasajes) === 10
    && count(array_unique(array_column($l->pasajes, 'capitulo'))) === 3 && $l->idioma === $codigo, ARRAY_FILTER_USE_BOTH)) === 9);
comprobar('cada cuento tiene su título y su autor (fictícia en todos)', count(array_filter($muestras, static fn (Libro $l): bool => $l->titulo !== '' && !str_starts_with($l->titulo, 'Libro sin') && mb_strlen($l->autor) > 10)) === 9);

echo "Preguntas y respuestas en cada idioma\n";
$conversadores = [];
foreach (array_keys($muestras) as $codigo) {
    $conversadores[$codigo] = Biblioteca::conversadorDeRuta($raiz, "$raiz/datos/estaticos/ejemplos/" . ($codigo === 'es' ? 'muestra.txt' : "muestra-$codigo.txt"));
}
$reglas = [
    'es' => ['hola', '¿Quién escribió este libro?', '¿Cómo se llama el libro?', '¿De qué trata?'],
    'en' => ['Hello', 'Who wrote this book?', 'What is the book called?', 'What is it about?'],
    'fr' => ['Bonjour', 'Qui a écrit ce livre ?', 'Comment s\'appelle le livre ?', 'De quoi parle ce livre ?'],
    'pt' => ['Olá', 'Quem escreveu este livro?', 'Como se chama o livro?', 'Sobre o que fala?'],
    'it' => ['Ciao', 'Chi ha scritto questo libro?', 'Come si chiama il libro?', 'Di cosa parla?'],
    'de' => ['Hallo', 'Wer hat das Buch geschrieben?', 'Wie heißt das Buch?', 'Worum geht es?'],
    'ru' => ['Привет', 'Кто написал эту книгу?', 'Как называется книга?', 'О чем эта книга?'],
    'zh' => ['你好', '谁写了这本书？', '这本书叫什么名字？', '这本书讲什么？'],
    'ja' => ['こんにちは', '誰が書きましたか？', '本の名前は何ですか？', 'どんな話ですか？'],
];
$bien = 0;
$detalle = [];
foreach ($reglas as $codigo => [$saludo, $autor, $titulo, $resumen]) {
    $libro = $muestras[$codigo];
    $r = [$conversadores[$codigo]->responder($saludo), $conversadores[$codigo]->responder($autor), $conversadores[$codigo]->responder($titulo), $conversadores[$codigo]->responder($resumen)];
    $ok = str_contains($r[0], $libro->titulo) && str_contains($r[1], $libro->autor) && str_contains($r[1], $libro->titulo)
        && str_contains($r[2], $libro->titulo) && !str_contains($r[2], $libro->autor)
        && str_contains($r[3], $libro->titulo) && str_contains($r[3], $libro->autor) && !str_contains($r[3], '{');
    $bien += (int) $ok;
    if (!$ok) {
        $detalle[] = "$codigo: " . json_encode($r, JSON_UNESCAPED_UNICODE);
    }
}
comprobar('el saludo, el autor, el título y el resumen se entienden y se responden en cada uno de los 9 idiomas', $bien === 9, implode(' | ', $detalle));
$sinEncontrar = [];
foreach (['es' => 'dragones', 'en' => 'dragons', 'fr' => 'dragons', 'pt' => 'dragões', 'it' => 'draghi', 'de' => 'Drachen', 'ru' => 'драконы', 'zh' => '龙', 'ja' => '龍'] as $codigo => $q) {
    $sinEncontrar[$codigo] = $conversadores[$codigo]->responder($q) === Idioma::cargar($codigo)->mensaje('no-encuentro', ['titulo' => $muestras[$codigo]->titulo]);
}
comprobar('lo que el libro no dice se contesta «no encuentro», en el idioma del libro', !in_array(false, $sinEncontrar, true), json_encode($sinEncontrar) ?: '');
comprobar('la respuesta que cita lleva la cabecera en el idioma del libro', str_starts_with($conversadores['de']->responder('Was stand in dem Brief?'), 'Das sagt das Buch:')
    && str_starts_with($conversadores['ja']->responder('手紙には何が書いてありましたか？'), '本にはこう書かれています：')
    && str_starts_with($conversadores['en']->responder('What did the letter say?'), 'This is what the book says:'));
comprobar('un libro en otro idioma no usa la paráfrasis, y «/original» lo explica en su idioma', !$conversadores['en']->parafrasea()
    && $conversadores['en']->responder('/original') === Idioma::cargar('en')->mensaje('estilo.no-disponible'));
comprobar('los temas del resumen de un libro en chino son pares de caracteres', preg_match('/^《托马斯的时光》.*：(\S+?、){4}\S+?。/u', $conversadores['zh']->responder('这本书讲什么？')) === 1, $conversadores['zh']->responder('这本书讲什么？'));

echo "Evaluación en cada idioma (pruebas/datos/evaluacion-idiomas.tsv)\n";
$porLibro = [];
foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/evaluacion-idiomas.tsv") as [$ruta, $pregunta, $aceptables]) {
    $porLibro[$ruta][] = [$pregunta, explode(',', $aceptables)];
}
$resumenEval = [];
$peor = 8;
foreach ($porLibro as $ruta => $preguntas) {
    $conversador = Biblioteca::conversadorDeRuta($raiz, "$raiz/$ruta");
    $libro = $conversador->libro();
    $textos = array_column($libro->pasajes, 'texto');
    $aciertos = 0;
    foreach ($preguntas as [$pregunta, $aceptables]) {
        foreach ($conversador->pasajesPara($pregunta, Conversador::MAX_CITAS) as $r) {
            if (in_array((string) array_search($r['texto'], $textos, true), $aceptables, true)) {
                $aciertos++;
                break;
            }
        }
    }
    $resumenEval[$libro->idioma] = "$aciertos/" . count($preguntas);
    $peor = min($peor, $aciertos);
}
echo '  ' . implode(', ', array_map(static fn (string $codigo, string $v): string => "$codigo $v", array_keys($resumenEval), $resumenEval)) . "\n";
comprobar('la evaluación acierta al menos 7 de 8 preguntas en cada uno de los 8 idiomas', count($resumenEval) === 8 && $peor >= 7, json_encode($resumenEval) ?: '');

echo "Vectores entre idiomas (pruebas/datos/vectores-idiomas.tsv y vectores-libros.tsv)\n";
$filas = 0;
foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/vectores-idiomas.tsv", 3) as [$codigo, $frase, $esperados]) {
    $filas++;
    $obtenidos = implode(' ', Idioma::cargar($codigo)->terminos($frase));
    comprobar("$codigo: «" . mb_substr($frase, 0, 30) . '…»', $obtenidos === $esperados, "obtuve «{$obtenidos}»");
}
comprobar('el archivo de frases tiene 28 filas', $filas === 28, (string) $filas);
$filasLibros = 0;
$filasSilencio = 0;
$conversadoresSilencio = [];
$libros = [];
foreach (Lineas::filasDelArchivo("$raiz/pruebas/datos/vectores-libros.tsv") as $partes) {
    if ($partes[0] === '@libro') {
        [, $ruta, $codigo, $titulo, $autor, $n] = $partes;
        $libros[$ruta] = Libro::desdeArchivo("$raiz/$ruta");
        comprobar("$ruta: idioma, título, autor y pasajes", $libros[$ruta]->idioma === $codigo && $libros[$ruta]->titulo === $titulo
            && $libros[$ruta]->autor === $autor && count($libros[$ruta]->pasajes) === (int) $n);
        continue;
    }
    if ($partes[0] === 'silencio') {
        [, $ruta, $pregunta, $calla] = $partes;
        $conversadoresSilencio[$ruta] ??= Biblioteca::conversadorDeRuta($raiz, "$raiz/$ruta");
        $filasSilencio++;
        if ((int) ($conversadoresSilencio[$ruta]->pasajesPara($pregunta, 2) === []) !== (int) $calla) {
            comprobar("$ruta «{$pregunta}» " . ($calla === '1' ? 'calla' : 'cita algo'), false);
        }
        continue;
    }
    [, $ruta, $pregunta, $pasaje, $puntaje] = $partes;
    $l = $libros[$ruta];
    $idioma = Idioma::cargar($l->idioma);
    $indiceL = new Indice(array_map(static fn (array $p): array => $idioma->terminos($p['texto']), $l->pasajes));
    $mejor = $indiceL->buscar(Biblioteca::sinonimosDeRuta($raiz, "$raiz/$ruta", $l)->expandir($idioma->terminos($pregunta)), 1)[0];
    $filasLibros++;
    if ((int) $pasaje !== $mejor['pasaje'] || sprintf('%.6f', $mejor['puntaje']) !== $puntaje) {
        comprobar("$ruta «{$pregunta}» → pasaje $pasaje, puntaje $puntaje", false, sprintf('obtuve %d, %.6f', $mejor['pasaje'], $mejor['puntaje']));
    }
}
comprobar("las $filasLibros preguntas de pruebas/datos/vectores-libros.tsv dan el mismo pasaje y puntaje", $filasLibros === 64, (string) $filasLibros);
comprobar("las $filasSilencio filas «silencio» de pruebas/datos/vectores-libros.tsv: el chat calla o cita igual que en el archivo", $filasSilencio === 78, (string) $filasSilencio);

echo "Palabras repetidas (se normalizan y se reducen a su raíz una sola vez)\n";
foreach (Idioma::CODIGOS as $codigoMemo) {
    $idiomaMemo = Idioma::cargar($codigoMemo);
    $textoMemo = 'Árboles árbol Árboles ÁRBOL 林中的树木 木 the trees the TREES';
    $primera = $idiomaMemo->formas($textoMemo);
    $primeraT = $idiomaMemo->terminos($textoMemo);
    comprobar("$codigoMemo: la segunda lectura del mismo texto da lo mismo que la primera", $idiomaMemo->formas($textoMemo) === $primera && $idiomaMemo->terminos($textoMemo) === $primeraT);
}
$formasEs = Idioma::cargar('es')->formas('Árbol árbol');
comprobar('la forma escrita se conserva aunque la palabra se repita: «árbol» y su forma normalizada «arbol»', $formasEs === [['arbol', 'árbol'], ['arbol', 'árbol']], json_encode($formasEs) ?: '');
$zh = Idioma::cargar('zh');
$mezcla = 'abc林中的树木x 林中的树木';
$antesMezcla = $zh->palabras($mezcla);
comprobar('en chino, una corrida con letras latinas da lo mismo la segunda vez (caracteres, pares y la palabra latina de dos letras o más)',
    $zh->palabras($mezcla) === $antesMezcla && in_array('abc', $antesMezcla, true) && in_array('林中', $antesMezcla, true) && !in_array('x', $antesMezcla, true), json_encode($antesMezcla, JSON_UNESCAPED_UNICODE) ?: '');

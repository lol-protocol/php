<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: errores que ya pasaron con letras partidas al recortar, espacios de más o de menos al juntar
 * trozos de texto, el idioma declarado con su región y la marca de Gutenberg en varias líneas.
 */

use ChatLibros\Busqueda\CarpetaDeCopias;
use ChatLibros\Chat\Conversador;
use ChatLibros\Estilo\ElectorDeOracion;
use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\TextoDeXhtml;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Libros\XhtmlAPasajes;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;

echo "Letras partidas, espacios al juntar texto e idioma con región\n";
$recortada = static function (string $codigo, string $oracion, string $pregunta): string {
    $idioma = Idioma::cargar($codigo);
    return (new ElectorDeOracion($idioma, null))->elegir($oracion, $idioma->terminos($pregunta));
};
$enRuso = $recortada('ru', str_repeat('он говорил ', 25) . 'что надо жить; ' . str_repeat('она молчала ', 20) . '.', 'говорил');
$enChino = $recortada('zh', str_repeat('他们说话', 30) . '开会；' . str_repeat('她沉默不语', 20) . '。', '说话');
comprobar('una oración larga recortada en «жить;» o «开会；» conserva entera su última letra',
    str_ends_with($enRuso, 'что надо жить (…)') && str_ends_with($enChino, '开会 (…)'), "$enRuso / $enChino");

comprobar('Lineas::unir pone un espacio entre palabras y ninguno en medio de un texto en chino o japonés',
    Lineas::unir(['uno', 'dos']) === 'uno dos' && Lineas::unir(['他来到了上', '海。', '“好。”', '他说']) === '他来到了上海。“好。”他说'
    && Lineas::unir(['他说 OK', '好']) === '他说 OK 好' && Lineas::unir(['He left…', '“Why?”']) === 'He left… “Why?”' && Lineas::unir([]) === '');
$partido = Libro::desdeTexto("语言：zh\n\n第一章\n\n他来到了上\n海，很高兴。");
comprobar('una palabra china partida entre dos líneas del .txt se encuentra', $partido->pasajes[0]['texto'] === '他来到了上海，很高兴。'
    && (new Conversador($partido))->pasajesPara('上海') !== []);
comprobar('las ventanas de un libro en chino no llevan espacios que el libro no tiene',
    Ventanas::partir([['capitulo' => '一', 'texto' => '他来了。他走了。她笑了。她哭了。']], 3, 1)[0]['texto'] === '他来了。他走了。她笑了。');

$conBloque = XhtmlAPasajes::pasajes("<html><body><h2>Chapter 1<div>The start</div></h2><p>東京\n大学 and\nmore</p></body></html>", null);
comprobar('EPUB: un bloque dentro de un encabezado va separado, y un salto de línea entre ideogramas no es un espacio',
    $conBloque === [['capitulo' => 'Chapter 1 The start', 'texto' => '東京大学 and more']]);
$enlace = TextoDeXhtml::documento('<nav><a href="a">Chapter 1<br/>The start<sup><a href="#fn1">1</a></sup></a></nav>')->getElementsByTagName('nav')->item(0);
comprobar('EPUB: el título de la tabla de contenido no pega lo que separa un <br>', $enlace !== null && str_starts_with(TextoDeXhtml::de($enlace), 'Chapter 1 The start'));

$idiomaDe = static fn (string $codigo): string => Libro::desdeTexto("Idioma: $codigo\n\nxyz abc")->idioma;
comprobar('«Idioma: en-GB» y «pt_BR» valen en un .txt como en un EPUB', $idiomaDe('en-GB') === 'en' && $idiomaDe('pt_BR') === 'pt' && $idiomaDe('xx-YY') === Idioma::GENERICO);

$marcaPartida = Gutenberg::convertir("Title: Foo\n\n*** START OF THE PROJECT GUTENBERG EBOOK A VERY LONG\nTITLE ***\n\nCHAPTER I\n\nHola.\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***\n");
comprobar('Gutenberg: la marca de inicio vale aunque un título largo la parta en dos líneas', $marcaPartida === ['texto' => "Title: Foo\n\n# CHAPTER I\n\nHola.\n", 'capitulos' => 1, 'avisos' => []]);

$carpetaDeCopias = carpeta_temporal('copias-a-medias');
chmod($carpetaDeCopias, 0700);
touch("$carpetaDeCopias/tmpViejo", time() - 7200);
touch("$carpetaDeCopias/tmpNuevo");
(new CarpetaDeCopias($carpetaDeCopias, 4))->guardar('a', 'x');
comprobar('la caché borra lo que un pedido interrumpido dejó a medias, y no lo que otro está escribiendo',
    !is_file("$carpetaDeCopias/tmpViejo") && is_file("$carpetaDeCopias/tmpNuevo") && is_file("$carpetaDeCopias/a.copia"));

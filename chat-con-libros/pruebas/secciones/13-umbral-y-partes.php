<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: el umbral de «libro largo» por tamaño y las etiquetas de capítulo repetidas por partes.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes.
 */

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Libro;

echo "Umbral de libro largo por tamaño y capítulos repetidos por partes\n";
$enorme = str_repeat('palabra ', 30000);
$pocosParrafos = Libro::desdeTexto("Title: Enorme\nLanguage: es\n\n# Uno\n\n$enorme\n\n# Dos\n\n$enorme\n");
comprobar('un libro de pocos párrafos pero de más de 200.000 caracteres es largo', AjustesDeBusqueda::esLargo($pocosParrafos) && AjustesDeBusqueda::paraLibro($pocosParrafos)->dosPasos);
$chico = Libro::desdeTexto("Title: Chico\nLanguage: es\n\n# Uno\n\nUn párrafo corto.\n");
comprobar('un libro chico sigue siendo de párrafos', !AjustesDeBusqueda::esLargo($chico) && !AjustesDeBusqueda::paraLibro($chico)->dosPasos);

$partes = Libro::desdeTexto("Title: Partes\nLanguage: en\n\n# Part 1\n\n# Chapter I\n\nOne lamp.\n\n# Chapter II\n\nTwo lamps.\n\n# Part 2\n\n# Chapter I\n\nThree lamps.\n\n# Chapter II\n\nFour lamps.\n");
$capitulos = array_values(array_unique(array_column($partes->pasajes, 'capitulo')));
comprobar('los capítulos con la misma etiqueta en partes distintas no se funden', count($capitulos) === 4 && $capitulos[2] === 'Chapter I · 2', implode(' | ', $capitulos));

$zh = Gutenberg::convertir("Title: 紅樓夢\nLanguage: Chinese\n\n*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\n第一回　甄士隱夢幻識通靈　賈雨村風塵懷閨秀\n此開卷第一回也。\n作者自云曾歷過一番夢幻之後。\n\n第二回\n賈夫人仙逝揚州城\n冷子興演說榮國府\n\n話說賈夫人病重。\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***\n");
comprobar('en chino, un encabezado que ya trae su título no se come las líneas de texto de abajo', str_contains($zh['texto'], "\n此開卷第一回也。") && !str_contains($zh['texto'], '# 第一回　甄士隱夢幻識通靈　賈雨村風塵懷閨秀 此開卷'), $zh['texto']);
comprobar('en chino, un encabezado que es solo la etiqueta sí junta el título de abajo', str_contains($zh['texto'], '# 第二回 賈夫人仙逝揚州城 冷子興演說榮國府'), $zh['texto']);

$guiones = Gutenberg::convertir("Title: Uno\nLanguage: Chinese\n\n*** START OF THE PROJECT GUTENBERG EBOOK X ***\n\n第一回\n----------------------------------------\n甄士隱夢幻\n\n話說甄士隱。\n第二回\n\n話說賈雨村。\n\n*** END OF THE PROJECT GUTENBERG EBOOK X ***\n");
comprobar('en chino, el separador de guiones no entra al título y «第二回» pegado al texto abre capítulo', $guiones['capitulos'] === 2 && str_contains($guiones['texto'], '# 第一回 甄士隱夢幻') && !str_contains($guiones['texto'], '----'), $guiones['texto']);

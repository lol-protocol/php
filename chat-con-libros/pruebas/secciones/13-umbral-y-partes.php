<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: el umbral de «libro largo» por tamaño y las etiquetas de capítulo repetidas por partes.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes.
 */

use ChatLibros\Ajustes;
use ChatLibros\Libro;

echo "Umbral de libro largo por tamaño y capítulos repetidos por partes\n";
$enorme = str_repeat('palabra ', 30000);
$pocosParrafos = Libro::desdeTexto("Title: Enorme\nLanguage: es\n\n# Uno\n\n$enorme\n\n# Dos\n\n$enorme\n");
comprobar('un libro de pocos párrafos pero de más de 200.000 caracteres es largo', Ajustes::esLargo($pocosParrafos) && Ajustes::paraLibro($pocosParrafos)->dosPasos);
$chico = Libro::desdeTexto("Title: Chico\nLanguage: es\n\n# Uno\n\nUn párrafo corto.\n");
comprobar('un libro chico sigue siendo de párrafos', !Ajustes::esLargo($chico) && !Ajustes::paraLibro($chico)->dosPasos);

$partes = Libro::desdeTexto("Title: Partes\nLanguage: en\n\n# Part 1\n\n# Chapter I\n\nOne lamp.\n\n# Chapter II\n\nTwo lamps.\n\n# Part 2\n\n# Chapter I\n\nThree lamps.\n\n# Chapter II\n\nFour lamps.\n");
$capitulos = array_values(array_unique(array_column($partes->pasajes, 'capitulo')));
comprobar('los capítulos con la misma etiqueta en partes distintas no se funden', count($capitulos) === 4 && $capitulos[2] === 'Chapter I · 2', implode(' | ', $capitulos));

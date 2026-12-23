<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: lo que PHP y Java hacían distinto con textos raros, encontrado comparando los dos con miles de
 * textos al azar. Cada caso está también en java/pruebas/chatlibros/PruebasIdiomas.java, con el mismo resultado.
 */

use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Plegado;

echo "Textos raros: PHP y Java responden igual\n";
comprobar('un separador de línea de Unicode dentro del título no lo pierde', Libro::desdeTexto("Título: Uno\u{2028}Dos\n\nHola.")->titulo === "Uno\u{2028}Dos");
comprobar('oraciones no deja espacios de Unicode en los lados', Ventanas::oraciones("　Uno. 　Dos.\u{a0}\x0c") === ['Uno.', 'Dos.']);
comprobar('un comentario sangrado con «　» en una tabla de datos es un comentario', Lineas::utiles("　# nota\n　\na\tb") === ["a\tb"]);
comprobar('la sigma final griega se pliega como las demás', Plegado::plegar('ΟΔΟΣ') === Plegado::plegar('οδοσ') && Plegado::plegar('οδος') === 'οδοσ');
comprobar('a igual uso, los temas van por orden de bytes, también con ideogramas raros',
    str_contains((new Conversador(Libro::desdeTexto("Idioma: es\n\nｶﾞ 𠮷野")))->responder('resumen'), 'ｶﾞ, 𠮷野'));
$conversadorRaro = new Conversador(Libro::desdeTexto("Idioma: es\n\nHola."));
comprobar('una pregunta con solo espacios de Unicode está vacía, y una orden entre ellos es una orden',
    $conversadorRaro->responder("　\u{a0}") === Idioma::cargar('es')->mensaje('vacia')
    && $conversadorRaro->responder('　/original　') === Idioma::cargar('es')->mensaje('estilo.no-disponible'));
$carpetaTerminal = carpeta_temporal('terminal');
file_put_contents("$carpetaTerminal/entrada.txt", mb_convert_encoding("¿Quién se llamaba Tomás?\n", 'Windows-1252', 'UTF-8'));
$respuestaTerminal = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(Rutas::raiz() . '/bin/chat.php') . ' < ' . escapeshellarg("$carpetaTerminal/entrada.txt") . ' 2>&1');
comprobar('bin/chat.php entiende una pregunta escrita en Windows-1252, y contesta en su idioma (antes, en francés)',
    str_contains($respuestaTerminal, 'Esto dice el libro:') && str_contains($respuestaTerminal, '[Capítulo 1: El relojero]'), $respuestaTerminal);

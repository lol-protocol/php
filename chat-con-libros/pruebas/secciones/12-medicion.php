<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: bin/medir.php (la medición con libros reales) y los capítulos con ordinal en alemán.
 * Se carga con require desde ejecutar.php, así que comparte sus variables y sus ayudantes (comprobar, carpeta_temporal, crear_arbol).
 */

use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Libro;
use ChatLibros\Rutas;

echo "Medición con libros reales (bin/medir.php) y capítulos con ordinal en alemán\n";
$carpetaMedir = carpeta_temporal('medir');
crear_arbol($carpetaMedir, [
    'medir.txt' => "Title: Prueba\nLanguage: en\n\n# Chapter 1\n\nThe lighthouse keeper polished the great lamp every evening.\n\n# Chapter 2\n\nA baker sold warm bread near the harbour every morning.\n\n# Chapter 3\n\nThe sailor repaired the torn sail before the storm arrived.\n\n# Chapter 4\n\nThe night was quiet and the sea was calm.\n",
    'medir.tsv' => "# una por línea\nWho polished the lamp?\tlamp\nWho sold bread?\tbaker|bread\nPregunta sin clave en el libro\tzzzz\nWhat is everywhere?\tthe\n",
]);
$medir = static fn (string $argumentos): string => (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/medir.php") . " $argumentos 2>&1; echo codigo=\$?");
$medida = $medir(escapeshellarg("$carpetaMedir/medir.txt") . ' ' . escapeshellarg("$carpetaMedir/medir.tsv"));
comprobar('medir.php cuenta las válidas y acierta las del libro de prueba', str_contains($medida, 'En total, 2 preguntas válidas: capítulo 1° 2 (100 %)') && str_contains($medida, 'codigo=0'), $medida);
comprobar('medir.php descarta la pregunta cuya clave no está en el libro y la que no distingue capítulo',
    str_contains($medida, 'descartada (medir): 0 capítulos con la clave') && str_contains($medida, 'descartada (medir): 4 capítulos con la clave'), $medida);
comprobar('medir.php sin pares de archivos explica el uso y sale con 2', str_contains($medir(''), 'codigo=2') && str_contains($medir(escapeshellarg("$carpetaMedir/medir.txt")), 'codigo=2'));
comprobar('medir.php --modo=parrafos y --modo=largo miden lo mismo con otros ajustes',
    str_contains($medir(escapeshellarg("$carpetaMedir/medir.txt") . ' ' . escapeshellarg("$carpetaMedir/medir.tsv") . ' --modo=parrafos'), 'párrafos')
    && str_contains($medir(escapeshellarg("$carpetaMedir/medir.txt") . ' ' . escapeshellarg("$carpetaMedir/medir.tsv") . ' --modo=largo'), 'largo'));

$aleman = Libro::desdeTexto("Title: Eins\nLanguage: de\n\n# Erstes Kapitel\n\nEs war einmal ein Müller.\n\n# Zweites Kapitel\n\nEr hatte eine Tochter.\n\n# Drittes Kapitel\n\nSie ging fort.\n");
comprobar('un libro en alemán con «Erstes Kapitel» tiene sus tres capítulos', count(array_unique(array_column($aleman->pasajes, 'capitulo'))) === 3);
$alemanGutenberg = Gutenberg::convertir("Title: Zwei\nLanguage: German\n\n*** START OF THE PROJECT GUTENBERG EBOOK ZWEI ***\n\nErstes Kapitel\n\nEs war einmal ein Müller.\n\nZweites Kapitel\n\nEr hatte eine Tochter.\n\n*** END OF THE PROJECT GUTENBERG EBOOK ZWEI ***\n");
comprobar('Gutenberg en alemán detecta «Erstes Kapitel» y «Zweites Kapitel»', $alemanGutenberg['capitulos'] === 2, (string) $alemanGutenberg['capitulos']);

echo "Los scripts de bin/ rechazan lo que no entienden\n";
$correr = static fn (string $script, string $argumentos): string => (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$raiz/bin/$script") . " $argumentos 2>&1; echo \"codigo=\$?\"");
$antes = (string) file_get_contents("$raiz/manifiesto.tsv");
$s = $correr('manifiesto.php', '--comprobr');
comprobar('manifiesto.php con un argumento mal escrito sale con 2 y no escribe nada (antes lo escribía)', str_contains($s, 'Argumento desconocido: --comprobr') && str_contains($s, 'codigo=2') && file_get_contents("$raiz/manifiesto.tsv") === $antes, $s);
$s = $correr('vectores.php', '--escribr');
comprobar('vectores.php con un argumento mal escrito sale con 2', str_contains($s, 'Argumento desconocido: --escribr') && str_contains($s, 'codigo=2'), $s);
$libroMuestra = escapeshellarg("$raiz/datos/estaticos/ejemplos/muestra-en.txt");
$s = $correr('generar-preguntas.php', escapeshellarg("$raiz/no-existe.txt"));
comprobar('generar-preguntas.php con un libro que no existe lo dice sin volcar la traza', str_contains($s, 'No se pudo leer el libro') && !str_contains($s, 'Stack trace') && str_contains($s, 'codigo=1'), $s);
$s = $correr('generar-preguntas.php', "$libroMuestra --n=abc");
comprobar('generar-preguntas.php con --n que no es un número muestra el uso (antes daba cero preguntas)', str_contains($s, 'uso: php bin/generar-preguntas.php') && str_contains($s, 'codigo=2'), $s);
$s = $correr('generar-preguntas.php', "$libroMuestra --fuera=3 --de=" . escapeshellarg("$raiz/no-existe.txt"));
comprobar('generar-preguntas.php con un --de que no existe lo dice', str_contains($s, 'No se pudo leer el libro') && !str_contains($s, 'Stack trace') && str_contains($s, 'codigo=1'), $s);
$s = $correr('medir.php', escapeshellarg("$raiz/no-existe.txt") . ' ' . escapeshellarg("$raiz/no-existe.tsv"));
comprobar('medir.php con un libro que no existe lo dice sin volcar la traza', str_contains($s, 'No se pudo leer el libro') && !str_contains($s, 'Stack trace') && str_contains($s, 'codigo=1'), $s);
$s = $correr('medir.php', $libroMuestra . ' ' . escapeshellarg("$raiz/no-existen-preguntas.tsv"));
comprobar('medir.php con un archivo de preguntas que no existe lo dice y sale con 1 (antes seguía con un aviso de PHP y 0 preguntas)', str_contains($s, 'No se pudo leer el archivo de preguntas') && !str_contains($s, 'Warning') && str_contains($s, 'codigo=1'), $s);
$s = $correr('preparar-gutenberg.php', escapeshellarg("$raiz/no-existe.txt"));
comprobar('preparar-gutenberg.php con un archivo que no existe dice cuál y sale con 2', str_contains($s, 'No se pudo leer el libro') && str_contains($s, 'uso: php bin/preparar-gutenberg.php') && str_contains($s, 'codigo=2'), $s);
$vacio = tempnam(sys_get_temp_dir(), 'gut');
$s = $correr('preparar-gutenberg.php', escapeshellarg($vacio) . ' -');
@unlink($vacio);
comprobar('preparar-gutenberg.php con un archivo sin texto lo dice y sale con 1 (antes salía sin decir nada)', str_contains($s, 'No encontré texto') && str_contains($s, 'codigo=1'), $s);
comprobar('la ruta del cuento de muestra de Rutas existe', is_file("$raiz/" . Rutas::LIBRO_DE_MUESTRA));

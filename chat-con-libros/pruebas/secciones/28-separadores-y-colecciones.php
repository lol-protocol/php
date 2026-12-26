<?php
declare(strict_types=1);

/* Parte de pruebas/ejecutar.php: los adornos que separan escenas no son texto ni capítulos, y una carpeta no pierde libros sin decirlo. */

use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\XhtmlAPasajes;
use ChatLibros\Texto\Lineas;

echo "Separadores de escena y colecciones\n";
$leer = static fn (Libro $l): array => array_map(static fn (array $p): string => "{$p['capitulo']}: {$p['texto']}", $l->pasajes);
$conAdornos = $leer(Libro::desdeTexto("# Uno\n\nHola.\n\n# # #\n\nSigue.\n* * *\nY más.\n\n—…\n\n#\n\n# Dos\n\nFin.\n"));
comprobar('«# # #», «* * *» y «#» separan escenas del mismo capítulo, y no son texto ni título',
    $conAdornos === ['Uno: Hola.', 'Uno: Sigue.', 'Uno: Y más.', 'Uno: —…', 'Dos: Fin.'], implode(' | ', $conAdornos));
comprobar('esAdorno no toma por adorno una frase, un signo de puntuación ni una cifra',
    Lineas::esAdorno('◆') && Lineas::esAdorno('———') && !Lineas::esAdorno('') && !Lineas::esAdorno('…') && !Lineas::esAdorno('—¿?') && !Lineas::esAdorno('# 1') && !Lineas::esAdorno('»'));
$enEpub = XhtmlAPasajes::pasajes('<html><body><h2>Uno</h2><p>Hola.</p><h3>* * *</h3><p>Sigue.</p><p>* * *</p><p>Fin.</p></body></html>', null);
comprobar('EPUB: un «* * *», en un párrafo o en un encabezado, ni se cita ni abre capítulo',
    array_column($enEpub, 'texto') === ['Hola.', 'Sigue.', 'Fin.'] && array_unique(array_column($enEpub, 'capitulo')) === ['Uno']);

$tomo = static fn (string $texto): Libro => Libro::desdeTexto("Título: Obras\n\n# Capítulo I\n\n$texto\n");
$tomos = Libro::coleccion('Todo', [$tomo('El gato duerme.'), $tomo('El perro ladra.')]);
comprobar('una colección no funde dos tomos con el mismo título',
    $tomos->obras === ['Obras', 'Obras · 2'] && array_column($tomos->pasajes, 'capitulo') === ['Obras — Capítulo I', 'Obras · 2 — Capítulo I']);

$carpeta = sys_get_temp_dir() . '/chat-con-libros-prueba-' . getmypid() . '/Mis_tomos';
mkdir($carpeta, 0700, true);
file_put_contents("$carpeta/a.txt", "Título: A\n\nHola a todos.\n");
file_put_contents("$carpeta/b.txt", '');
$avisos = [];
$deLaCarpeta = Biblioteca::cargarRuta("$carpeta/.", static function (string $motivo) use (&$avisos): void {
    $avisos[] = $motivo;
});
comprobar('una carpeta dicha como «.» lleva su nombre, y avisa del libro sin texto que deja fuera',
    $deLaCarpeta->titulo === 'Mis tomos' && $deLaCarpeta->obras === ['A'] && $avisos === ['b.txt no tiene texto que leer.'], implode(' ', $avisos));
array_map(unlink(...), ["$carpeta/a.txt", "$carpeta/b.txt"]);
rmdir($carpeta);
rmdir(dirname($carpeta));

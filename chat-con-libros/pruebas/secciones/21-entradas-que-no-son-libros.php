<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: archivos que no son texto, colecciones con un libro roto, tablas de modernización mal hechas,
 * títulos con marcas de los mensajes y la marca de Gutenberg partida en un .txt sin preparar.
 */

use ChatLibros\Estilo\Modernizador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;
use ChatLibros\Web\ListaDeLibros;

echo "Entradas que no son libros, colecciones con un libro roto y títulos con marcas\n";
$carpetaRara = carpeta_temporal('raras');
$motivoDe = static function (callable $hacer): string {
    try {
        $hacer();
        return '';
    } catch (\RuntimeException $e) {
        return $e->getMessage();
    }
};
$ajenos = ['un PDF' => "%PDF-1.4\n%\xE2\xE3", 'un zip' => "PK\x03\x04abc", 'un documento antiguo de Office' => "\xD0\xCF\x11\xE0abc", 'un RTF' => '{\rtf1 hola}'];
$noDichos = [];
foreach ($ajenos as $formato => $bytes) {
    file_put_contents("$carpetaRara/x.txt", $bytes);
    if (!str_contains($motivoDe(static fn () => Libro::desdeArchivo("$carpetaRara/x.txt")), "es $formato")) {
        $noDichos[] = $formato;
    }
}
comprobar('un PDF, un Word, un documento de Office o un RTF no se leen como si fueran un libro: se dice qué son', $noDichos === [], implode(', ', $noDichos));

mkdir("$carpetaRara/lista/Obra", 0700, true);
file_put_contents("$carpetaRara/lista/Obra/a.txt", "Título: A\nIdioma: es\n\nEl barco salió del puerto.");
file_put_contents("$carpetaRara/lista/Obra/b.epub", 'no es un zip');
$saltados = [];
$obra = Biblioteca::cargarRuta("$carpetaRara/lista/Obra", static function (string $motivo) use (&$saltados): void {
    $saltados[] = $motivo;
});
comprobar('un EPUB roto no tumba la colección: se cargan los demás y se dice cuál falta',
    count($obra->pasajes) === 1 && count($saltados) === 1 && str_contains($saltados[0], 'b.epub'), implode(' ', $saltados));
$enLaWeb = ListaDeLibros::armar(new Biblioteca("$carpetaRara/lista", ['.']), true)['libros'][0] ?? [];
comprobar('la lista de la web trae la colección con el aviso del libro que falta', !isset($enLaWeb['error']) && str_contains($enLaWeb['aviso'] ?? '', 'b.epub'));
$porTerminal = correr_script('chat.php', "$carpetaRara/lista/Obra");
comprobar('la terminal avisa del libro que queda fuera y sigue', str_contains($porTerminal, 'queda fuera') && str_contains($porTerminal, 'b.epub') && str_contains($porTerminal, 'codigo=0'), $porTerminal);
unlink("$carpetaRara/lista/Obra/a.txt");
comprobar('si ninguno de la carpeta se puede leer, es un error con su motivo',
    str_contains($motivoDe(static fn () => Biblioteca::cargarRuta("$carpetaRara/lista/Obra")), 'b.epub'));

file_put_contents("$carpetaRara/t.modernizar.json", '{"frases":["a","b"]}');
comprobar('una tabla de modernización escrita como lista ([…]) se rechaza al cargarla, no a mitad de la conversación',
    str_contains($motivoDe(static fn () => new Modernizador("$carpetaRara/t.modernizar.json")), 'frases'));
file_put_contents("$carpetaRara/t.modernizar.json", '{"frases":{"12":"doce"}}');
comprobar('una tabla con un número como palabra moderniza sin fallar', str_contains((new Modernizador("$carpetaRara/t.modernizar.json"))->modernizar('Eran 12 barcos.'), 'doce'));

comprobar('un título que dice «{autor}» sale tal cual en los mensajes',
    str_contains(Idioma::cargar('es')->mensaje('saludo', ['titulo' => 'El {autor} oculto', 'autor' => 'Ana']), '«El {autor} oculto», de Ana'));
$partida = Libro::desdeTexto("Title: X\n\n*** START OF THE PROJECT GUTENBERG EBOOK A LONG\nTITLE ***\n\nCHAPTER I\n\nIt was dark.\n\n*** END OF THE PROJECT GUTENBERG EBOOK A LONG\nTITLE ***\nLicense");
comprobar('la marca de Gutenberg en dos líneas no deja su segunda línea como texto del libro',
    $partida->pasajes === [['capitulo' => 'CHAPTER I', 'texto' => 'It was dark.']]);

<?php
declare(strict_types=1);

/*
 * Pasa un libro de Project Gutenberg (el «Plain Text UTF-8» de cualquier idioma) al formato de este proyecto:
 *
 *   php bin/preparar-gutenberg.php pg2000.txt                    # escribe datos/dinamicos/mis-libros/<título>.txt
 *   php bin/preparar-gutenberg.php pg2000.txt datos/dinamicos/mis-libros/otro.txt
 *   php bin/preparar-gutenberg.php pg2000.txt -                  # lo escribe por la salida estándar
 *
 * Se baja de https://www.gutenberg.org/ebooks/<número> (la versión «Plain Text UTF-8»). Quita el encabezado y la
 * licencia, saca el título, el autor y el idioma, y arma los capítulos; ver src/Libros/Gutenberg.php para lo que entiende y lo
 * que no, y revisa el resultado. Los libros de Gutenberg son de dominio público en Estados Unidos; en tu país puede no
 * ser así: no los subas al repositorio (datos/dinamicos/mis-libros/ está en .gitignore).
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Consola\Consola;
use ChatLibros\Libros\Gutenberg;
use ChatLibros\Libros\Libro;
use ChatLibros\Rutas;

const USO = 'uso: php bin/preparar-gutenberg.php libro-de-gutenberg.txt [salida.txt | -]';

$entrada = $argv[1] ?? null;
if ($entrada === null || in_array($entrada, ['-h', '--help', '--ayuda'], true)) {
    // Sin argumento o pidiendo ayuda: el uso (por la salida de errores, como siempre), y no es un error.
    fwrite(STDERR, USO . "\n");
    exit(0);
}
if (count($argv) > 3) {
    Consola::fallar("Sobra un argumento: {$argv[3]}\n" . USO, 2);
}
Consola::intentar(static fn () => Libro::exigirTexto($entrada));
$bytes = is_file($entrada) ? @file_get_contents($entrada) : false;
if ($bytes === false) {
    Consola::fallar("No se pudo leer el libro: $entrada\n" . USO, 2);
}
$resultado = Gutenberg::convertir($bytes);
foreach ($resultado['avisos'] as $aviso) {
    fwrite(STDERR, "aviso: $aviso\n");
}
if ($resultado['capitulos'] === 0 && trim($resultado['texto']) === '') {
    Consola::fallar("No encontré texto en $entrada: ¿es el «Plain Text UTF-8» de Project Gutenberg?");
}
$salida = $argv[2] ?? null;
if ($salida === '-') {
    echo $resultado['texto'];
    exit(0);
}
if ($salida === null) {
    $nombre = preg_match('/^(?:Title|Título):\s*(.+)$/mu', $resultado['texto'], $m) === 1 ? $m[1] : pathinfo($entrada, PATHINFO_FILENAME);
    $nombre = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $nombre), '-');
    // Un nombre de archivo no puede pasar de 255 bytes, y hay títulos más largos.
    $nombre = rtrim(mb_strcut($nombre, 0, 200), '-');
    $salida = Rutas::raiz() . '/' . Rutas::MIS_LIBROS . '/' . ($nombre !== '' ? $nombre : 'libro') . '.txt';
    if (is_file($salida) && file_get_contents($salida) !== $resultado['texto']) {
        Consola::fallar("Ya existe $salida y es distinto (¿lo corregiste a mano?). Para reemplazarlo, escribe su ruta como segundo argumento.");
    }
}
if (!is_dir(dirname($salida)) && !@mkdir(dirname($salida), 0777, true) && !is_dir(dirname($salida))) {
    Consola::fallar('No pude crear la carpeta ' . dirname($salida));
}
Consola::escribir($salida, $resultado['texto']);
echo "Escribí $salida: {$resultado['capitulos']} capítulos, " . number_format(strlen($resultado['texto']), 0, ',', '.') . " bytes.\n";

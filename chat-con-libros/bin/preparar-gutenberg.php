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

use ChatLibros\Libros\Gutenberg;

$entrada = $argv[1] ?? null;
if ($entrada === null || in_array($entrada, ['-h', '--help', '--ayuda'], true) || !is_file($entrada)) {
    fwrite(STDERR, "uso: php bin/preparar-gutenberg.php libro-de-gutenberg.txt [salida.txt | -]\n");
    exit($entrada === null || in_array($entrada, ['-h', '--help', '--ayuda'], true) ? 0 : 2);
}
$resultado = Gutenberg::convertir((string) file_get_contents($entrada));
foreach ($resultado['avisos'] as $aviso) {
    fwrite(STDERR, "aviso: $aviso\n");
}
if ($resultado['capitulos'] === 0 && trim($resultado['texto']) === '') {
    exit(1);
}
$salida = $argv[2] ?? null;
if ($salida === '-') {
    echo $resultado['texto'];
    exit(0);
}
if ($salida === null) {
    $nombre = preg_match('/^(?:Title|Título):\s*(.+)$/mu', $resultado['texto'], $m) === 1 ? $m[1] : pathinfo($entrada, PATHINFO_FILENAME);
    $nombre = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $nombre), '-');
    $salida = __DIR__ . '/../datos/dinamicos/mis-libros/' . ($nombre !== '' ? $nombre : 'libro') . '.txt';
}
if (!is_dir(dirname($salida))) {
    mkdir(dirname($salida), 0777, true);
}
file_put_contents($salida, $resultado['texto']);
echo "Escribí $salida: {$resultado['capitulos']} capítulos, " . number_format(strlen($resultado['texto']), 0, ',', '.') . " bytes.\n";

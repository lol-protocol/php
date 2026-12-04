<?php
declare(strict_types=1);

/*
 * Chat en la terminal con un libro:
 *
 *   php bin/chat.php                          # usa ejemplos/muestra.txt, sin IA
 *   php bin/chat.php ruta/al/libro.txt        # cualquier .txt con el formato del README
 *   php bin/chat.php ruta/al/libro.epub       # un EPUB
 *   php bin/chat.php mis-libros/Un-autor      # una carpeta con varios libros: se consulta como uno solo
 *   php bin/chat.php --ia ruta/al/libro.txt   # además redacta con Claude (ver README: modo con IA)
 *   php bin/chat.php --ayuda                  # todas las opciones
 *   php bin/chat.php --estilo=original libro.txt   # solo con <libro>.modernizar.json: el texto tal como está
 *                                                  # (por defecto «moderno»; en la conversación: /original, /moderno)
 *
 * Escribe una pregunta y Enter; «salir» (o Ctrl+D) termina.
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Biblioteca;
use ChatLibros\Conversador;
use ChatLibros\Dialogo;
use ChatLibros\GeneradorClaude;
use ChatLibros\Idioma;
use ChatLibros\Parafrasea;

function uso(): string
{
    return <<<'TXT'
Uso: php bin/chat.php [opciones] [libro.txt | libro.epub | carpeta]

Sin argumento usa ejemplos/muestra.txt. Una carpeta con varios libros se consulta como uno solo.

Opciones:
  --ia                 además redacta la respuesta con Claude (ver «Modo con IA» en el README)
  --estilo=moderno     libros con <libro>.modernizar.json: lo cuenta en lenguaje actual (por defecto)
  --estilo=original    libros con <libro>.modernizar.json: el texto tal como está en el libro
  --ayuda, -h          muestra esto
  --                   lo que sigue es la ruta del libro, aunque empiece con «-»

En la conversación: «salir» (o Ctrl+D) termina; /original y /moderno cambian el estilo.

TXT;
}

$usarIa = false;
$estilo = Parafrasea::MODERNO;
$ruta = null;
$soloRutas = false;
foreach (array_slice($argv, 1) as $argumento) {
    if (!$soloRutas && $argumento === '--') {
        $soloRutas = true;
    } elseif (!$soloRutas && in_array($argumento, ['-h', '--help', '--ayuda'], true)) {
        echo uso();
        exit(0);
    } elseif (!$soloRutas && $argumento === '--ia') {
        $usarIa = true;
    } elseif (!$soloRutas && $argumento === '--estilo') {
        fwrite(STDERR, "--estilo necesita un valor: --estilo=moderno o --estilo=original.\n");
        exit(1);
    } elseif (!$soloRutas && str_starts_with($argumento, '--estilo=')) {
        $estilo = substr($argumento, strlen('--estilo='));
        if ($estilo !== Parafrasea::MODERNO && $estilo !== Parafrasea::ORIGINAL) {
            fwrite(STDERR, "--estilo debe ser «moderno» o «original».\n");
            exit(1);
        }
    } elseif (!$soloRutas && str_starts_with($argumento, '-')) {
        fwrite(STDERR, "Opción desconocida: $argumento\n\n" . uso());
        exit(1);
    } elseif ($ruta === null) {
        $ruta = $argumento;
    } else {
        fwrite(STDERR, "Solo se acepta un libro o una carpeta de libros (llegó también: $argumento).\n");
        exit(1);
    }
}
$ruta ??= __DIR__ . '/../ejemplos/muestra.txt';

if (!is_file($ruta) && !is_dir($ruta)) {
    fwrite(STDERR, "No encuentro el libro ni la carpeta de libros: $ruta\n");
    exit(1);
}
if ($usarIa && ($motivo = GeneradorClaude::motivoNoDisponible()) !== null) {
    fwrite(STDERR, "No se puede usar --ia. $motivo\n");
    exit(1);
}

try {
    // Un .txt, un .epub o una carpeta con libros (se consulta como una colección).
    $libro = Biblioteca::cargarRuta($ruta);
} catch (\RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
if ($libro->pasajes === []) {
    fwrite(STDERR, "No hay texto que leer en: $ruta\n");
    exit(1);
}

// Los sinónimos del idioma del libro y, si existen, los del libro («<libro>.sinonimos.tsv») o los de la colección («sinonimos.tsv» en su carpeta).
$sinonimos = Biblioteca::sinonimosDeRuta(dirname(__DIR__), $ruta, $libro);
$conversador = new Conversador($libro, $sinonimos, null, Biblioteca::modernizadorDeRuta($ruta));
$conversador->conEstilo($estilo);
$dialogo = new Dialogo($conversador, $usarIa ? new GeneradorClaude() : null);

// Los textos de arranque van en el idioma del libro.
$idiomaLibro = Idioma::cargar($libro->idioma);
$datosCabecera = ['titulo' => $libro->titulo, 'autor' => $libro->autor, 'libros' => (string) count($libro->obras),
    'n' => (string) count($libro->pasajes), 'idioma' => $libro->idioma];
echo $idiomaLibro->mensaje($libro->obras !== [] ? 'cli.cabecera-coleccion' : 'cli.cabecera', $datosCabecera), "\n";
if ($usarIa) {
    echo $idiomaLibro->mensaje('cli.ia'), "\n";
}
if ($conversador->tieneEstilos()) {
    echo $idiomaLibro->mensaje('cli.estilo', ['estilo' => $conversador->estilo()]), "\n";
}
echo $idiomaLibro->mensaje('cli.escribe'), "\n";

$historial = [];
while (true) {
    echo "\n> ";
    $linea = fgets(STDIN);
    if ($linea === false) {
        echo "\n";
        break;
    }
    $pregunta = trim($linea);
    if (in_array(mb_strtolower($pregunta), ['salir', 'exit', 'chao'], true)) {
        break;
    }
    $respuesta = $dialogo->responder($pregunta, $historial);
    if (isset($respuesta['aviso'])) {
        echo '(', $respuesta['aviso'], ")\n";
    }
    echo $respuesta['texto'], "\n";
    if ($respuesta['modo'] !== 'reglas' && $pregunta !== '') {
        $historial[] = ['pregunta' => $pregunta, 'respuesta' => $respuesta['texto']];
        $historial = array_slice($historial, -Dialogo::MAX_HISTORIAL);
    }
}

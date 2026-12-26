<?php
declare(strict_types=1);

/*
 * Chat en la terminal con un libro:
 *
 *   php bin/chat.php                          # usa datos/estaticos/ejemplos/muestra.txt, sin IA
 *   php bin/chat.php ruta/al/libro.txt        # cualquier .txt con el formato del README
 *   php bin/chat.php ruta/al/libro.epub       # un EPUB
 *   php bin/chat.php ruta/al/libro.docx       # un Word
 *   php bin/chat.php ruta/al/libro.pdf        # un PDF (necesita el programa pdftotext)
 *   php bin/chat.php datos/dinamicos/mis-libros/Un-autor      # una carpeta con varios libros: se consulta como uno solo
 *   php bin/chat.php --ia ruta/al/libro.txt   # además redacta con Claude (ver README: modo con IA)
 *   php bin/chat.php --ayuda                  # todas las opciones
 *   php bin/chat.php --estilo=original libro.txt   # solo con <libro>.modernizar.json: el texto tal como está
 *                                                  # (por defecto «moderno»; en la conversación: /original, /moderno)
 *
 * Escribe una pregunta y Enter; «salir» (o Ctrl+D) termina.
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Chat\Conversador;
use ChatLibros\Chat\Dialogo;
use ChatLibros\Consola\ArgumentosDeChat;
use ChatLibros\Consola\Consola;
use ChatLibros\Ia\GeneradorClaude;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Rutas;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;

$pedidos = array_slice($argv, 1);
$argumentos = Consola::intentar(static fn (): ArgumentosDeChat => ArgumentosDeChat::leer($pedidos));
if ($argumentos->pideAyuda) {
    echo ArgumentosDeChat::USO, "\n";
    exit(0);
}
$ruta = $argumentos->ruta ?? Rutas::raiz() . '/' . Rutas::LIBRO_DE_MUESTRA;

if (!is_file($ruta) && !is_dir($ruta)) {
    Consola::fallar("No encuentro el libro ni la carpeta de libros: $ruta");
}
if ($argumentos->conIa && ($motivo = GeneradorClaude::motivoNoDisponible()) !== null) {
    Consola::fallar("No se puede usar --ia. $motivo");
}

// Un .txt, un .epub, un .docx, un .pdf o una carpeta con libros (se consulta como una colección), con los sinónimos del idioma y
// los suyos («<libro>.sinonimos.tsv» o «sinonimos.tsv» en la carpeta) y su modernización, si la tiene.
$conversador = Consola::intentar(static fn (): Conversador => Biblioteca::conversadorDeRuta(
    Rutas::raiz(),
    $ruta,
    alSaltar: static function (string $motivo): void {
        fwrite(STDERR, "Aviso: un libro de la carpeta queda fuera. $motivo\n");
    },
));
$libro = $conversador->libro();
if ($libro->pasajes === []) {
    Consola::fallar("No hay texto que leer en: $ruta");
}
$conversador->conEstilo($argumentos->estilo);
$dialogo = new Dialogo($conversador, $argumentos->conIa ? new GeneradorClaude() : null);

// Los textos de arranque van en el idioma del libro.
$idiomaLibro = $libro->perfil();
$datosCabecera = ['titulo' => $libro->titulo, 'autor' => $libro->autor, 'libros' => (string) count($libro->obras),
    'n' => (string) count($libro->pasajes), 'idioma' => $libro->idioma];
echo $idiomaLibro->mensaje($libro->obras !== [] ? 'cli.cabecera-coleccion' : 'cli.cabecera', $datosCabecera), "\n";
if ($argumentos->conIa) {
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
    $pregunta = Lineas::recortar(Normalizador::aUtf8($linea)); // una terminal vieja puede escribir en Windows-1252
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

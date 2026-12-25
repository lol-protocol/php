<?php

declare(strict_types=1);

// Uso: php bin/purgar.php entrada.jsonl --excluir=lista.txt [--en-sitio] [> salida.jsonl]
// Quita de un JSONL YA GENERADO a las personas de la lista de exclusión (las que `--excluir` solo evita al
// reprocesar). Lee y escribe línea por línea. Sin --en-sitio escribe en la salida estándar y no toca el
// archivo; con --en-sitio reemplaza el archivo (escribe uno temporal al lado y lo renombra).

require __DIR__ . '/../src/cargar.php';

use ParsingFbInMas\Cli;
use ParsingFbInMas\Purga;

$entrada = null;
$exclusiones = null;
$enSitio = false;
$uso = "Uso: php bin/purgar.php entrada.jsonl --excluir=lista.txt [--en-sitio] [> salida.jsonl]\n";
Cli::validar(array_slice($argv, 1), ['--excluir=', '--en-sitio'], $uso);

foreach (array_slice($argv, 1) as $arg) {
    if (($valor = Cli::valor($arg, '--excluir')) !== null) {
        $exclusiones = Cli::exclusiones($valor);
    } elseif ($arg === '--en-sitio') {
        $enSitio = true;
    } else {
        $entrada = $arg;
    }
}
if ($entrada === null || $exclusiones === null) {
    Cli::usoIncorrecto($uso);
}
Cli::sinUrls([$entrada]);
$origen = Cli::abrirLectura($entrada);

$temporal = $enSitio ? $entrada . '.purga-' . getmypid() . '.tmp' : null;
$destino = $temporal !== null ? @fopen($temporal, 'wb') : STDOUT;
if ($destino === false) {
    fwrite(STDERR, "No se pudo escribir $temporal\n");
    exit(1);
}

try {
    $c = Purga::flujo($origen, $destino, $exclusiones);
    fclose($origen);
    if ($temporal !== null) {
        // El archivo nuevo conserva los permisos del original, y solo lo reemplaza si se escribió completo.
        fclose($destino);
        @chmod($temporal, fileperms($entrada) & 0777);
        if (!rename($temporal, $entrada)) {
            throw new RuntimeException("No se pudo reemplazar $entrada");
        }
    }
} catch (RuntimeException $e) {
    if ($temporal !== null) {
        @unlink($temporal);
    }
    fwrite(STDERR, $e->getMessage() . ($temporal !== null ? ": $entrada queda como estaba" : '') . "\n");
    exit(1);
}

fwrite(STDERR, "{$c['leidas']} líneas, {$c['quitadas']} personas quitadas, {$c['parientes']} parientes quitados" . ($c['ilegibles'] > 0 ? ", {$c['ilegibles']} líneas ilegibles conservadas sin revisar" : '') . "\n");
exit($c['ilegibles'] > 0 ? 1 : 0);

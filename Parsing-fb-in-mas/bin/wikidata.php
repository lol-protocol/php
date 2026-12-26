<?php

declare(strict_types=1);

// Uso: php bin/wikidata.php volcado.json[.gz|.bz2] [--pais=Q298] [--max=N] [--capturado=AAAA-MM-DD] [--excluir=lista.txt] [--progreso]
// Escribe un perfil JSON por línea (JSONL) de cada persona que consta como fallecida.
// Lee un volcado local de Wikidata (CC0) en streaming: no descarga nada.

require __DIR__ . '/../src/cargar.php';

use ParsingFbInMas\Cli;
use ParsingFbInMas\Exclusiones;
use ParsingFbInMas\Lote;
use ParsingFbInMas\Perfil;
use ParsingFbInMas\Wikidata;

$ruta = null;
$pais = null;
$maximo = null;
$capturado = null;
$progreso = false;
$exclusiones = Exclusiones::vacia();
$uso = "Uso: php bin/wikidata.php volcado.json[.gz|.bz2] [--pais=Q298] [--max=N] [--capturado=AAAA-MM-DD] [--excluir=lista.txt] [--progreso]\nEsto no descarga el volcado: bájalo tú.\n";
Cli::validar(array_slice($argv, 1), ['--pais=', '--max=', '--capturado=', '--progreso', '--excluir='], $uso);

foreach (array_slice($argv, 1) as $arg) {
    if (($valor = Cli::valor($arg, '--pais')) !== null) {
        $pais = $valor;
        if (!Wikidata::esId($pais)) {
            Cli::fallar("--pais pide un identificador de Wikidata, como Q298 (Chile)");
        }
    } elseif (($valor = Cli::valor($arg, '--max')) !== null) {
        $maximo = Cli::entero('--max', $valor, 1);
    } elseif (($valor = Cli::valor($arg, '--capturado')) !== null) {
        $capturado = Cli::fecha('--capturado', $valor);
    } elseif ($arg === '--progreso') {
        $progreso = true;
    } elseif (($valor = Cli::valor($arg, '--excluir')) !== null) {
        $exclusiones = Cli::exclusiones($valor);
    } else {
        $ruta = $arg;
    }
}
if ($ruta === null) {
    Cli::usoIncorrecto($uso);
}
Cli::sinUrls([$ruta]);

try {
    $excluidos = 0;
    $r = Wikidata::recorrer($ruta, static function (Perfil $p) use ($exclusiones, &$excluidos): void {
        $perfil = $p->aArreglo();
        if ($exclusiones->contiene($perfil)) {
            $excluidos++;
            return;
        }
        echo json_encode($perfil, Lote::JSON), "\n";
    }, $pais, $maximo, $capturado, $progreso ? static function (int $lineas, int $aceptadas): void {
        fwrite(STDERR, number_format($lineas) . " líneas leídas, $aceptadas personas\n");
    } : null);
} catch (RuntimeException $e) {
    Cli::fallar($e->getMessage(), 1);
}
fwrite(STDERR, "{$r['lineas']} líneas, {$r['leidas']} con fecha de muerte, {$r['decodificadas']} decodificadas" . ($r['corruptas'] > 0 ? " ({$r['corruptas']} corruptas, saltadas)" : '') . ", {$r['aceptadas']} personas, " . ($r['aceptadas'] - $excluidos) . " escritas ($excluidos excluidas)\n");
if (!$r['completo']) {
    Cli::fallar('El volcado termina sin su «]» final: el archivo está cortado (¿una descarga a medias?) y lo escrito es solo una parte. Vuelve a bajarlo.', 1);
}

<?php

declare(strict_types=1);

// Uso: php bin/cruzar.php a.jsonl b.jsonl [--idioma=spa] [--excluir=lista.txt]
//                         [--umbral=0.6] [--anios=5] [--palabras=2]
// Propone parejas de personas FALLECIDAS que podrían ser la misma, de dos archivos JSONL
// (la salida de analizar.php --jsonl o de wikidata.php). No fusiona nada. Los perfiles que
// pueden estar vivos se omiten, y se cuenta cuántos.
//
// Lee b.jsonl para armar un índice compacto (solo lo necesario para comparar) y a.jsonl línea por
// línea, sin cargarlo entero: pon como `b` el archivo más chico.
//   --umbral    puntaje mínimo para ser candidata (0 a 1; por defecto 0.6)
//   --anios     diferencia máxima entre nacimientos, en años (por defecto 5)
//   --palabras  palabras del nombre que deben coincidir (por defecto 2)

require __DIR__ . '/../src/cargar.php';

use DefamatoryContentReview\Phonetic\PhoneticFolderRegistry;
use ParsingFbInMas\Cli;
use ParsingFbInMas\Cruce;
use ParsingFbInMas\Exclusiones;
use ParsingFbInMas\Json;
use ParsingFbInMas\Lote;
use ParsingFbInMas\OpcionesCruce;

/**
 * Los perfiles de un JSONL, de uno en uno. Quita a los de la lista de exclusión y cuenta cuántos quitó, y cuenta
 * las líneas que no son un objeto JSON (se saltan: no se pueden comparar).
 *
 * @param array{quitados: int, ilegibles: int} $cuenta
 * @return Generator<int, array<string, mixed>>
 */
function leerPerfiles(string $ruta, Exclusiones $exclusiones, array &$cuenta): Generator
{
    $f = is_file($ruta) ? @fopen($ruta, 'rb') : false;
    if ($f === false) {
        throw new RuntimeException("$ruta: no se pudo leer");
    }
    try {
        while (($linea = fgets($f)) !== false) {
            $texto = rtrim($linea, "\r\n");
            $perfil = Json::objeto($texto);
            if ($perfil === null) {
                $cuenta['ilegibles'] += $texto === '' ? 0 : 1;
                continue;
            }
            if ($exclusiones->contiene($perfil)) {
                $cuenta['quitados']++;
                continue;
            }
            yield $perfil;
        }
    } finally {
        fclose($f);
    }
}

$archivos = [];
$idioma = 'spa';
$exclusiones = Exclusiones::vacia();
$umbral = 0.6;
$anios = 5;
$palabras = 2;
$uso = "Uso: php bin/cruzar.php a.jsonl b.jsonl [--idioma=spa] [--excluir=lista.txt] [--umbral=0.6] [--anios=5] [--palabras=2]\n";
Cli::validar(array_slice($argv, 1), ['--idioma=', '--umbral=', '--anios=', '--palabras=', '--excluir='], $uso);

foreach (array_slice($argv, 1) as $arg) {
    if (($valor = Cli::valor($arg, '--idioma')) !== null) {
        $idioma = $valor;
    } elseif (($valor = Cli::valor($arg, '--umbral')) !== null) {
        $umbral = Cli::decimal('--umbral', $valor);
    } elseif (($valor = Cli::valor($arg, '--anios')) !== null) {
        $anios = Cli::entero('--anios', $valor, 0);
    } elseif (($valor = Cli::valor($arg, '--palabras')) !== null) {
        $palabras = Cli::entero('--palabras', $valor, 1);
    } elseif (($valor = Cli::valor($arg, '--excluir')) !== null) {
        $exclusiones = Cli::exclusiones($valor);
    } else {
        $archivos[] = $arg;
    }
}
if (count($archivos) !== 2 || !PhoneticFolderRegistry::isSupported($idioma)) {
    Cli::usoIncorrecto($uso);
}
foreach ($archivos as $archivo) {
    if (Lote::esUrl($archivo)) {
        fwrite(STDERR, "$archivo: esto no descarga archivos; guárdalo y pásame el archivo.\n");
        exit(2);
    }
}
try {
    $opciones = new OpcionesCruce($umbral, $anios, $palabras);
} catch (InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(2);
}

$cuentaA = ['quitados' => 0, 'ilegibles' => 0];
$cuentaB = ['quitados' => 0, 'ilegibles' => 0];
try {
    $indice = Cruce::indexar(leerPerfiles($archivos[1], $exclusiones, $cuentaB), $idioma);
    $omitidosA = 0;
    $candidatos = Cruce::cruzar(leerPerfiles($archivos[0], $exclusiones, $cuentaA), $indice, $idioma, $opciones, $omitidosA);
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

foreach ($candidatos as $c) {
    echo json_encode($c, Lote::JSON), "\n";
}
foreach ([[$archivos[0], $cuentaA], [$archivos[1], $cuentaB]] as [$archivo, $cuenta]) {
    if ($cuenta['quitados'] > 0) {
        fwrite(STDERR, "$archivo: {$cuenta['quitados']} perfiles omitidos por la lista de exclusión\n");
    }
    if ($cuenta['ilegibles'] > 0) {
        fwrite(STDERR, "$archivo: {$cuenta['ilegibles']} líneas que no son un objeto JSON, saltadas\n");
    }
}
fwrite(STDERR, count($candidatos) . " candidatos; " . ($indice->omitidos + $omitidosA) . " perfiles omitidos por poder estar vivos\n");

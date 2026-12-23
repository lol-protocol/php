<?php

declare(strict_types=1);

// Uso: php bin/wikidata-nombres.php volcado.json[.gz] perfiles.jsonl [--excluir=lista.txt]
// Segundo recorrido del volcado: pone nombre a los lugares y parientes de los perfiles que escribió
// wikidata.php (que los deja como identificadores, p. ej. Q2887). Escribe los perfiles en JSONL.
// El nombre de un pariente solo se resuelve si el volcado lo da por fallecido.

require __DIR__ . '/../src/cargar.php';

use ParsingFbInMas\Cli;
use ParsingFbInMas\Json;
use ParsingFbInMas\Lote;
use ParsingFbInMas\Wikidata;

$archivos = [];
$exclusiones = null;
$uso = "Uso: php bin/wikidata-nombres.php volcado.json[.gz] perfiles.jsonl [--excluir=lista.txt]\nEsto no descarga el volcado: bájalo tú.\n";
Cli::validar(array_slice($argv, 1), ['--excluir='], $uso);

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--excluir=')) {
        $exclusiones = Cli::exclusiones(substr($arg, 10));
    } else {
        $archivos[] = $arg;
    }
}
if (count($archivos) !== 2 || Lote::esUrl($archivos[0]) || Lote::esUrl($archivos[1])) {
    Cli::usoIncorrecto($uso);
}

if (!is_file($archivos[1]) || ($entrada = fopen($archivos[1], 'rb')) === false) {
    Cli::noSePudoLeer($archivos[1]);
}

/**
 * Las líneas del archivo de perfiles, de una en una: el texto y su perfil (null si la línea no es un objeto JSON).
 * En memoria solo hay una línea.
 */
$lineas = static function () use ($entrada): Generator {
    rewind($entrada);
    while (($linea = fgets($entrada)) !== false) {
        $texto = rtrim($linea, "\r\n");
        if ($texto !== '') {
            yield [$texto, Json::objeto($texto)];
        }
    }
};
/** Solo los perfiles legibles, para pedir identificadores. */
$perfiles = static function () use ($lineas): Generator {
    foreach ($lineas() as [, $p]) {
        if ($p !== null) {
            yield $p;
        }
    }
};

try {
    $quiero = Wikidata::identificadoresPedidos($perfiles());
    $datos = Wikidata::leerNombres($archivos[0], $quiero);
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
$total = 0;
$ilegibles = 0;
foreach ($lineas() as [$texto, $p]) {
    if ($p === null) {
        // No se puede completar, pero tampoco se pierde: sale tal cual (como en purgar.php) y se cuenta.
        echo $texto, "\n";
        $ilegibles++;
        continue;
    }
    echo json_encode(Wikidata::completarNombres($p, $datos, $exclusiones), Lote::JSON), "\n";
    $total++;
}
fclose($entrada);
$pendientes = count(array_diff(array_keys($quiero), array_keys($datos)));
fwrite(STDERR, $total . ' perfiles, ' . Wikidata::contarResueltos($datos) . " nombres resueltos, {$pendientes} identificadores no están en el volcado"
    . ($ilegibles > 0 ? ", $ilegibles líneas que no son un objeto JSON conservadas sin completar" : '') . "\n");

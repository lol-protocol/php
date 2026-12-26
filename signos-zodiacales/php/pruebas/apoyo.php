<?php

declare(strict_types=1);

/** Lo que comparten las pruebas: las comprobaciones, el recuento y las fechas. Lo carga ejecutar.php. */

// Un aviso de PHP (un índice que no existe…) corta las pruebas: sin esto pasaría inadvertido.
set_error_handler(function (int $nivel, string $mensaje, string $archivo, int $linea): never {
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});

$fallos = [];
$comprobaciones = 0;

function igual(mixed $esperado, mixed $obtenido, string $donde): void
{
    global $fallos, $comprobaciones;
    $comprobaciones++;
    if ($esperado !== $obtenido) {
        $fallos[] = "$donde: esperado " . json_encode($esperado, JSON_UNESCAPED_UNICODE) . ', obtenido ' . json_encode($obtenido, JSON_UNESCAPED_UNICODE);
    }
}

function lanza(callable $f, string $donde): void
{
    global $fallos, $comprobaciones;
    $comprobaciones++;
    try {
        $f();
        $fallos[] = "$donde: tendría que lanzar una excepción";
    } catch (Throwable) {
        // bien
    }
}

/**
 * Las frases de cada idioma: [...argumentos, texto esperado], contra $consulta(...argumentos, idioma).
 *
 * @param array<string, list<list<mixed>>> $porIdioma
 */
function frases(array $porIdioma, callable $consulta, string $nombre): void
{
    foreach ($porIdioma as $idioma => $filas) {
        foreach ($filas as $argumentos) {
            $texto = array_pop($argumentos);
            igual($texto, $consulta(...[...$argumentos, $idioma]), "$nombre " . implode(' ', $argumentos) . " $idioma");
        }
    }
}

/**
 * La huella SHA-256 de las frases de todas las $claves en cada idioma, una por línea.
 *
 * @param array<string, string> $porIdioma
 * @param list<list<mixed>> $claves
 */
function huellas(array $porIdioma, array $claves, callable $consulta, string $nombre): void
{
    foreach ($porIdioma as $idioma => $huella) {
        $textos = array_map(fn (array $k): string => $consulta(...[...$k, $idioma]), $claves);
        igual($huella, hash('sha256', implode("\n", $textos)), "$nombre (los " . count($claves) . ") $idioma");
    }
}

/** Un día (AAAA-MM-DD) a medianoche UTC. */
function utc(string $fecha): DateTimeImmutable
{
    return new DateTimeImmutable($fecha, new DateTimeZone('UTC'));
}

function dia(string $mesDia): DateTimeImmutable
{
    return utc("2024-$mesDia"); // 2024 es bisiesto
}

function ids(?array $signos): ?array
{
    return $signos === null ? null : array_map(fn (array $s): string => $s['id'], $signos);
}

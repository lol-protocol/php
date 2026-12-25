<?php

declare(strict_types=1);

/** Lo que comparten las pruebas: las comprobaciones, el recuento y las fechas. Lo carga ejecutar.php. */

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

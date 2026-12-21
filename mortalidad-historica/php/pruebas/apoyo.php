<?php

declare(strict_types=1);

// Lo que comparten las pruebas del port a PHP: el contador de comprobaciones y sus tres formas de comprobar.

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

function casiIgual(?float $esperado, ?float $obtenido, string $donde): void
{
    global $fallos, $comprobaciones;
    $comprobaciones++;
    $bien = $esperado === null || $obtenido === null ? $esperado === $obtenido : abs($esperado - $obtenido) < 1e-9;
    if (!$bien) {
        $fallos[] = "$donde: esperado " . json_encode($esperado) . ', obtenido ' . json_encode($obtenido);
    }
}

function lanza(callable $f, string $donde): void
{
    global $fallos, $comprobaciones;
    $comprobaciones++;
    try {
        $f();
        $fallos[] = "$donde: tendría que lanzar una excepción";
    } catch (InvalidArgumentException) {
        // bien
    }
}

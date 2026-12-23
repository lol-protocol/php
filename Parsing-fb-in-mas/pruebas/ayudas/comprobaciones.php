<?php

declare(strict_types=1);

/** Páginas y respuestas de ejemplo, todas inventadas. */
define('MUESTRAS', dirname(__DIR__) . '/muestras');

/** Contadores de las comprobaciones (estáticos para que `igual()` no dependa de variables globales). */
final class Cuenta
{
    public static int $total = 0;
    public static int $fallos = 0;
}

function igual(string $que, mixed $esperado, mixed $real): void
{
    Cuenta::$total++;
    if ($esperado !== $real) {
        Cuenta::$fallos++;
        echo "FALLA: $que\n  esperado: " . var_export($esperado, true) . "\n  real:     " . var_export($real, true) . "\n";
    }
}

function muestra(string $nombre): string
{
    return (string) file_get_contents(MUESTRAS . "/$nombre.html");
}

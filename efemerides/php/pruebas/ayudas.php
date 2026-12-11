<?php

declare(strict_types=1);

namespace Efemerides\Pruebas;

use RuntimeException;
use Throwable;

/** Lo que comparten las pruebas del port: contar comprobaciones, anotar fallos y leer JSON. */
final class Comprobador
{
    /** @var list<string> */
    private static array $fallos = [];
    private static int $comprobaciones = 0;

    public static function igual(mixed $esperado, mixed $obtenido, string $donde): void
    {
        self::$comprobaciones++;
        if ($esperado !== $obtenido) {
            self::$fallos[] = "$donde: esperado " . json_encode($esperado, JSON_UNESCAPED_UNICODE) . ', obtenido ' . json_encode($obtenido, JSON_UNESCAPED_UNICODE);
        }
    }

    public static function cerca(float $esperado, float $obtenido, float $tolerancia, string $donde): void
    {
        self::$comprobaciones++;
        if (abs($esperado - $obtenido) > $tolerancia) {
            self::$fallos[] = "$donde: esperado $esperado ± $tolerancia, obtenido $obtenido";
        }
    }

    public static function lanza(callable $f, string $donde): void
    {
        self::$comprobaciones++;
        try {
            $f();
            self::$fallos[] = "$donde: tendría que lanzar una excepción";
        } catch (Throwable) {
            // bien
        }
    }

    /** Anota un fallo que ya se comprobó por otro camino (no cuenta como una comprobación más). */
    public static function fallo(string $mensaje): void
    {
        self::$fallos[] = $mensaje;
    }

    /** Suma comprobaciones hechas en bloque (un bucle que anota los fallos con `fallo()` sin pasar por `igual`). */
    public static function contar(int $cuantas): void
    {
        self::$comprobaciones += $cuantas;
    }

    /** @return list<string> */
    public static function fallos(): array
    {
        return self::$fallos;
    }

    public static function comprobaciones(): int
    {
        return self::$comprobaciones;
    }
}

/** La diferencia de dos longitudes en grados, en [-180, 180). */
function diferencia(float $a, float $b): float
{
    return fmod(fmod($a - $b + 540, 360) + 360, 360) - 180;
}

/** @return array<string, mixed> */
function leerJson(string $ruta): array
{
    $texto = file_get_contents($ruta);
    if ($texto === false) {
        throw new RuntimeException("no se puede leer $ruta");
    }
    return json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
}

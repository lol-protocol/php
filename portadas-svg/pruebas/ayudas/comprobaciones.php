<?php

declare(strict_types=1);

/** Aserciones: cada una lanza una excepción con lo esperado y lo obtenido. */

function igual(mixed $esperado, mixed $obtenido): void
{
    if ($esperado !== $obtenido) {
        throw new RuntimeException('esperado ' . var_export($esperado, true) . ', obtenido ' . var_export($obtenido, true));
    }
}

function aproximado(float $esperado, float $obtenido): void
{
    if (abs($esperado - $obtenido) > 1e-6) {
        throw new RuntimeException("esperado $esperado, obtenido $obtenido");
    }
}

function verdadero(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

/**
 * Falla si hay hallazgos, y los lista bajo `$titulo` (solo los `$maximo` primeros, si se da).
 *
 * @param list<string> $hallazgos
 */
function sinHallazgos(array $hallazgos, string $titulo, ?int $maximo = null): void
{
    verdadero($hallazgos === [], "$titulo:\n  " . implode("\n  ", array_slice($hallazgos, 0, $maximo)));
}

function lanza(string $clase, callable $cuerpo): void
{
    try {
        $cuerpo();
    } catch (Throwable $error) {
        if ($error instanceof $clase) {
            return;
        }
        throw new RuntimeException('lanzó ' . $error::class . ': ' . $error->getMessage(), 0, $error);
    }
    throw new RuntimeException("no lanzó $clase");
}

/** El texto contiene la aguja. */
function contiene(string $texto, string $aguja, string $mensaje): void
{
    verdadero(str_contains($texto, $aguja), $mensaje);
}

/** El texto no contiene la aguja. */
function noContiene(string $texto, string $aguja, string $mensaje): void
{
    verdadero(!str_contains($texto, $aguja), $mensaje);
}

/** La aguja sale exactamente `$veces` veces en el texto. */
function cuenta(int $veces, string $texto, string $aguja): void
{
    igual($veces, substr_count($texto, $aguja));
}

/** Lo que hace el cuerpo no es válido: lanza `InvalidArgumentException`. */
function rechaza(callable $cuerpo): void
{
    lanza(InvalidArgumentException::class, $cuerpo);
}

/**
 * El libro de ejemplo con estos cambios no es válido.
 *
 * @param array<string, mixed> $cambios
 */
function rechazaLibro(array $cambios): void
{
    rechaza(static fn () => libroDeEjemplo($cambios));
}

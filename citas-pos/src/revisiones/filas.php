<?php

declare(strict_types=1);

/**
 * Una fila del registro de revisiones: sus veredictos, cómo se identifica el elemento al que se refiere y cómo se arma
 * y se lee por posición. El archivo y su lectura están en registro.php.
 */

const VEREDICTOS_QUE_APRUEBAN = ['correcto', 'corregido'];
/** Mientras una fila diga esto, el elemento no se da por bueno aunque otro revisor haya puesto «correcto». */
const VEREDICTOS_QUE_BLOQUEAN = ['corregir', 'dudoso'];

/**
 * ¿Tiene la fila todas las columnas del registro (COLUMNAS_DE_REVISION)? Las demás se ignoran al leer y se avisan al validar.
 *
 * @param array<int, string|null> $fila
 */
function esFilaDeRevisionCompleta(array $fila): bool
{
    return count($fila) === count(COLUMNAS_DE_REVISION);
}

/** «idioma|alcance|elemento»: cómo se identifica algo que se puede revisar, en el registro y en los datos. */
function claveDeElemento(string $idioma, string $alcance, string $elemento): string
{
    return "$idioma|$alcance|$elemento";
}

/**
 * La clave del elemento al que se refiere una fila del registro (sus tres primeras columnas).
 *
 * @param list<string|null> $fila
 */
function claveDeFila(array $fila): string
{
    return claveDeElemento((string) $fila[0], (string) $fila[1], (string) $fila[2]);
}

/**
 * Una fila del registro, en el orden de COLUMNAS_DE_REVISION. Es el único lugar que arma una; los accesores de abajo,
 * el único que las lee por posición.
 *
 * @return list<string>
 */
function filaDeRevision(string $idioma, string $alcance, string $elemento, string $veredicto, string $revisor, string $fecha, string $nota): array
{
    return [$idioma, $alcance, $elemento, $veredicto, $revisor, $fecha, $nota];
}

/** @param list<string|null> $fila */
function veredictoDeFila(array $fila): string
{
    return (string) $fila[3];
}

/** @param list<string|null> $fila */
function revisorDeFila(array $fila): string
{
    return (string) $fila[4];
}

/** @param list<string|null> $fila */
function notaDeFila(array $fila): string
{
    return (string) $fila[6];
}

<?php

declare(strict_types=1);

/**
 * El registro de revisiones (datos/dinamicos/revisiones.csv): leerlo, saber qué elementos tienen el visto bueno y
 * escribirlo de vuelta. Las columnas y sus reglas, en docs/REVISIONES.md.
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

/**
 * Lee datos/dinamicos/revisiones.csv: la cabecera y cada fila con su número de línea (la cabecera es la 1; las vacías se saltan).
 *
 * @return array{cabecera: list<string|null>, filas: list<array{int, list<string|null>}>}
 */
function leerRevisiones(string $ruta): array
{
    $archivo = fopen($ruta, 'rb');
    if ($archivo === false) {
        throw new RuntimeException("No se pudo abrir $ruta");
    }
    $cabecera = fgetcsv($archivo, 0, ',', '"', '') ?: [];
    $filas = [];
    $numeroDeLinea = 1;
    while (($fila = fgetcsv($archivo, 0, ',', '"', '')) !== false) {
        $numeroDeLinea++;
        if ($fila !== [null]) {
            $filas[] = [$numeroDeLinea, $fila];
        }
    }
    fclose($archivo);
    return ['cabecera' => $cabecera, 'filas' => $filas];
}

/**
 * Lo que un revisor dio por bueno y nadie ha dejado pendiente: aprueba «correcto» o «corregido», y bloquea
 * un «corregir» o un «dudoso» de cualquier revisor hasta que quien mantiene el proyecto lo resuelva.
 *
 * @return array<string, true> "idioma|alcance|elemento"
 */
function elementosAprobados(string $ruta): array
{
    $aprobados = $bloqueados = [];
    foreach (leerRevisiones($ruta)['filas'] as [, $fila]) {
        if (!esFilaDeRevisionCompleta($fila)) {
            continue;
        }
        $clave = claveDeFila($fila);
        $veredicto = veredictoDeFila($fila);
        if (in_array($veredicto, VEREDICTOS_QUE_APRUEBAN, true)) {
            $aprobados[$clave] = true;
        } elseif (in_array($veredicto, VEREDICTOS_QUE_BLOQUEAN, true)) {
            $bloqueados[$clave] = true;
        }
    }
    return array_diff_key($aprobados, $bloqueados);
}

/**
 * Escribe el registro completo: la cabecera y las filas, en ese orden.
 *
 * @param list<string|null> $cabecera
 * @param list<list<string|null>> $filas
 */
function escribirRevisiones(string $ruta, array $cabecera, array $filas): void
{
    $archivo = fopen($ruta, 'wb');
    if ($archivo === false) {
        throw new RuntimeException("no se pudo escribir $ruta");
    }
    fputcsv($archivo, $cabecera, ',', '"', '');
    foreach ($filas as $fila) {
        fputcsv($archivo, $fila, ',', '"', '');
    }
    fclose($archivo);
}

<?php

declare(strict_types=1);

/**
 * El registro de revisiones (datos/dinamicos/revisiones.csv): leerlo, saber qué elementos tienen el visto bueno y
 * escribirlo de vuelta. Las columnas y sus reglas, en docs/REVISIONES.md; cómo es una fila, en filas.php.
 */

/**
 * Lee datos/dinamicos/revisiones.csv: la cabecera y cada fila con su número de línea (la cabecera es la 1; las vacías se saltan).
 *
 * @return array{cabecera: list<string|null>, filas: list<array{int, list<string|null>}>}
 */
function leerRevisiones(string $ruta): array
{
    $archivo = @fopen($ruta, 'rb');
    if ($archivo === false) {
        throw new RuntimeException("No se pudo abrir $ruta");
    }
    if (fread($archivo, 3) !== "\xEF\xBB\xBF") { // un BOM (lo pone Excel o el Bloc de notas de Windows) no es parte de la cabecera
        rewind($archivo);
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
 * @param array{cabecera: list<string|null>, filas: list<array{int, list<string|null>}>} $registro
 * @throws RuntimeException si la cabecera no son las COLUMNAS_DE_REVISION: sin ella no se sabe qué es cada columna
 */
function exigirCabeceraDeRevisiones(array $registro): void
{
    if ($registro['cabecera'] !== COLUMNAS_DE_REVISION) {
        throw new RuntimeException('Cabecera incorrecta; debe ser: ' . implode(',', COLUMNAS_DE_REVISION));
    }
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
 * Escribe el registro completo: la cabecera y las filas, en ese orden. Lo escribe aparte y lo pone en su sitio al
 * terminar: el registro lleva las firmas de las personas, y un disco lleno a medias no debe dejarlo cortado.
 *
 * @param list<string|null> $cabecera
 * @param list<list<string|null>> $filas
 * @throws RuntimeException si no se pudo escribir entero (el registro anterior queda como estaba)
 */
function escribirRevisiones(string $ruta, array $cabecera, array $filas): void
{
    $temporal = $ruta . '.tmp';
    $archivo = @fopen($temporal, 'wb');
    if ($archivo === false) {
        throw new RuntimeException("no se pudo escribir $ruta");
    }
    $escrito = true;
    foreach ([$cabecera, ...$filas] as $fila) {
        $escrito = $escrito && fputcsv($archivo, $fila, ',', '"', '') !== false;
    }
    $escrito = fclose($archivo) && $escrito;
    if (!$escrito || !@rename($temporal, $ruta)) {
        @unlink($temporal);
        throw new RuntimeException("no se pudo escribir $ruta");
    }
}

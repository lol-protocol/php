<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lista;

use PortadasSvg\Apoyo\Archivos;

/**
 * Un archivo CSV de libros leído como filas de celdas: en UTF-8 (con o sin marca BOM), con coma, punto y coma o
 * tabulador de separador (el que más veces sale en la primera línea).
 */
final class ArchivoCsv
{
    /**
     * Las filas del archivo, la de encabezados primero. Una línea en blanco es una fila con una sola celda `null`.
     *
     * @return list<list<string|null>>
     * @throws \InvalidArgumentException si no se puede leer o no está en UTF-8
     */
    public static function filas(string $ruta): array
    {
        $contenido = Archivos::leerONulo($ruta);
        if ($contenido === null) {
            throw new \InvalidArgumentException("$ruta: no existe o no se puede leer.");
        }
        if (str_starts_with($contenido, "\xEF\xBB\xBF")) {
            $contenido = substr($contenido, 3);
        }
        if (!mb_check_encoding($contenido, 'UTF-8')) {
            throw new \InvalidArgumentException("$ruta: el archivo no está en UTF-8. En Excel o LibreOffice, guárdalo como «CSV UTF-8».");
        }

        return self::partir($contenido, $ruta);
    }

    /** @return list<list<string|null>> */
    private static function partir(string $contenido, string $ruta): array
    {
        $separador = self::separadorDe($contenido);
        $flujo = fopen('php://memory', 'r+');
        if ($flujo === false) {
            throw new \RuntimeException("No se pudo leer $ruta.");
        }
        fwrite($flujo, $contenido);
        rewind($flujo);
        $filas = [];
        while (($celdas = fgetcsv($flujo, null, $separador, '"', '')) !== false) {
            // fgetcsv da [null] para una línea en blanco.
            $filas[] = array_map(static fn (?string $celda): ?string => $celda === null ? null : str_replace(["\r\n", "\r"], "\n", $celda), $celdas);
        }
        fclose($flujo);

        return $filas;
    }

    /** El separador que más veces sale en la primera línea; la coma si ninguno sale más que ella. */
    private static function separadorDe(string $contenido): string
    {
        $primera = strtok($contenido, "\r\n");
        $primera = $primera === false ? '' : $primera;
        $separador = ',';
        foreach ([';', "\t"] as $candidato) {
            if (substr_count($primera, $candidato) > substr_count($primera, $separador)) {
                $separador = $candidato;
            }
        }

        return $separador;
    }
}

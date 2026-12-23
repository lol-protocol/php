<?php

declare(strict_types=1);

namespace MortalidadHistorica;

use RuntimeException;

/** Lector de los CSV de datos/ (el de Mortalidad y el de Modelo): UTF-8, comillas dobles, sin carácter de escape. */
final class Csv
{
    /**
     * Las filas de un CSV como arrays asociativos columna => texto, sin las líneas en blanco.
     *
     * @return list<array<string, string>>
     */
    public static function filas(string $ruta): array
    {
        $archivo = @fopen($ruta, 'rb');
        if ($archivo === false) {
            throw new RuntimeException("No se pudo abrir $ruta");
        }
        $columnas = fgetcsv($archivo, 0, ',', '"', '');
        if ($columnas === false || in_array(null, $columnas, true)) {
            throw new RuntimeException("$ruta no tiene una cabecera válida");
        }
        $filas = [];
        while (($campos = fgetcsv($archivo, 0, ',', '"', '')) !== false) {
            if ($campos === [null]) {
                continue; // línea en blanco
            }
            $filas[] = array_combine($columnas, array_map(fn (?string $c): string => (string) $c, $campos));
        }
        fclose($archivo);

        return $filas;
    }
}

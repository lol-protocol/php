<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Libro\Lectura\ArchivoDeLibro;
use PortadasSvg\Libro\Lista\ArchivoCsv;
use PortadasSvg\Libro\Lista\ColumnasDeLista;
use PortadasSvg\Libro\Lista\FilaDeLista;
use PortadasSvg\Libro\Lista\IdDeLibro;

/**
 * Lee una lista de libros en CSV: una fila por libro, con una fila de encabezados. Cada fila pasa por los
 * mismos controles que un JSON (`Libro::desdeArray`), y los errores de todas las filas se dan juntos para
 * corregir la lista de una vez.
 *
 * Los encabezados no distinguen mayúsculas ni tildes (`Título` es `titulo`) y el separador puede ser
 * coma, punto y coma o tabulador. Una celda vacía equivale a no dar el dato. El archivo se lee con `ArchivoCsv`, las
 * columnas las define `ColumnasDeLista` y cada fila se interpreta con `FilaDeLista`.
 */
final class Lista
{
    /**
     * Con `$omitirErrores`, una fila con errores no detiene la lectura: se salta y su error se da a `$aviso`.
     *
     * @param (callable(string): void)|null $aviso
     * @return list<Libro>
     * @throws \InvalidArgumentException si la lista no se puede leer o alguna fila tiene errores
     */
    public static function leer(string $ruta, bool $omitirErrores = false, ?callable $aviso = null): array
    {
        $filas = ArchivoCsv::filas($ruta);
        $encabezados = ColumnasDeLista::leer(array_shift($filas) ?? [], $ruta);

        $libros = [];
        $errores = [];
        $ids = [];
        foreach ($filas as $indice => $celdas) {
            $numero = $indice + 2; // la fila 1 son los encabezados: así coincide con el número de fila de la hoja
            $id = null;
            try {
                $datos = FilaDeLista::datos($encabezados, $celdas);
                if ($datos === null) {
                    continue;
                }
                $id = is_string($datos['id'] ?? null) ? $datos['id'] : IdDeLibro::de($datos);
                unset($datos['id']);
                if (isset($ids[$id])) {
                    throw new \InvalidArgumentException("el id '$id' ya lo usa la fila {$ids[$id]}; da una columna 'id' distinta.");
                }
                $libro = Libro::desdeArray($id, ArchivoDeLibro::rutasDesde(dirname($ruta), $datos));
                // El id se reserva cuando el libro es bueno: una fila con errores no le quita el nombre a otra.
                $ids[$id] = $numero;
                $libros[] = $libro;
            } catch (\InvalidArgumentException $error) {
                // Los errores de Libro empiezan por el id, que aquí es un nombre inventado: no aporta.
                $mensaje = $id !== null && str_starts_with($error->getMessage(), "$id: ") ? substr($error->getMessage(), strlen($id) + 2) : $error->getMessage();
                $errores[] = "fila $numero" . FilaDeLista::nombreDe($celdas, $encabezados) . ': ' . $mensaje;
            }
        }

        self::darCuenta($errores, $ruta, $omitirErrores, $aviso);
        if ($libros === []) {
            throw new \InvalidArgumentException("$ruta: no tiene ningún libro (solo la fila de encabezados o nada).");
        }

        return $libros;
    }

    /**
     * Con errores: los avisa uno por uno si se omiten, o los da todos juntos en una excepción.
     *
     * @param list<string> $errores
     * @param (callable(string): void)|null $aviso
     */
    private static function darCuenta(array $errores, string $ruta, bool $omitirErrores, ?callable $aviso): void
    {
        if ($errores === []) {
            return;
        }
        if (!$omitirErrores) {
            throw new \InvalidArgumentException("$ruta: " . count($errores) . (count($errores) === 1 ? ' fila con errores' : ' filas con errores') . ":\n  " . implode("\n  ", $errores));
        }
        foreach ($errores as $error) {
            if ($aviso !== null) {
                $aviso("$ruta: se omite la $error");
            }
        }
    }
}

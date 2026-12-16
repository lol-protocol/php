<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;

/** Los libros que pidió la persona en la línea de comandos: los de los archivos JSON y los de las listas CSV. */
final class LibrosPedidos
{
    /**
     * Los libros de los archivos JSON y de las listas, por su id. Dos con el mismo id escribirían en la misma carpeta: es un error.
     *
     * @param callable(string): void $errores
     * @param list<string> $omitidas las filas de lista que se saltaron (con `--omitir-errores`); se llena aquí
     * @return array<string, Libro>
     */
    public static function leer(Opciones $opciones, callable $errores, array &$omitidas): array
    {
        $libros = [];
        $origenes = [];
        $agregar = static function (Libro $libro, string $origen) use (&$libros, &$origenes): void {
            if (isset($libros[$libro->id])) {
                throw new \InvalidArgumentException("$origen y {$origenes[$libro->id]} se llaman igual ('{$libro->id}') y escribirían en la misma carpeta. Renombra uno.");
            }
            $libros[$libro->id] = $libro;
            $origenes[$libro->id] = $origen;
        };
        foreach ($opciones->rutas as $ruta) {
            $agregar(Libro::desdeArchivo($ruta), $ruta);
        }
        foreach ($opciones->listas as $lista) {
            $avisarFila = static function (string $mensaje) use ($errores, &$omitidas): void {
                $omitidas[] = $mensaje;
                $errores("Aviso: $mensaje\n");
            };
            foreach (Lista::leer($lista, $opciones->omitirErrores, $avisarFila) as $libro) {
                $agregar($libro, "$lista (id '{$libro->id}')");
            }
        }

        return $libros;
    }
}

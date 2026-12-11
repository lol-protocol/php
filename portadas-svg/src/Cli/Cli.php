<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Salida\HojaDeContactos;
use PortadasSvg\Texto\Fuentes;

/**
 * Línea de comandos del generador. `bin/generar.php` solo la llama: así se puede probar sin lanzar
 * procesos.
 */
final class Cli
{
    private const USO = <<<'TXT'
        Uso:
          php bin/generar.php libro.json [más.json ...] [--salida=carpeta]
          php bin/generar.php --lista=libros.csv [--lista=otra.csv ...] [libro.json ...] [--omitir-errores] [--trazos] [--extra=carpeta]
                              [--incremental] [--manifiesto] [--json] [--indice] [--salida=carpeta] [--interruptores=carpeta]
          php bin/generar.php --comprobar
          php bin/generar.php --help

        Cada libro escribe sus SVG en <salida>/<nombre del archivo>/ (o <salida>/<id>/ si viene de una
        lista CSV). La salida por defecto es salida/.
        --lista lee una fila por libro de un CSV en UTF-8 (ver README.md); si alguna fila tiene errores, los
        da todos juntos y no escribe nada. Con --omitir-errores, salta las filas malas, las avisa y escribe
        el resto.
        --trazos escribe el texto como contornos en vez de con la fuente incrustada: se ve igual en cualquier
        visor, pero el texto ya no se puede seleccionar ni buscar.
        --extra=carpeta usa los .json de esa carpeta (ver herramientas/glifos-extra.py) para las letras que las
        fuentes del proyecto no tienen; solo se dibujan con --trazos. Sin la opción, se buscan en datos/extra/.
        --incremental no vuelve a escribir los libros que no cambiaron desde la última vez (sus datos, el modo y el
        generador); sirve para editar una lista de cientos de libros por tandas.
        --manifiesto escribe <salida>/manifiesto.json con cada libro, sus archivos, tamaños y avisos.
        --indice escribe <salida>/indice.svg, una hoja con la portada de cada libro en miniatura (con su título y autor).
        --json imprime ese mismo manifiesto por la salida estándar, en lugar de una línea por libro: para usar el
        generador desde otro programa. Los avisos y los errores siguen saliendo como texto por la salida de errores.
        --interruptores=carpeta no escribe las piezas que el interruptor pos.portadas (de interruptores/) tiene apagadas.
        Sin esta opción no se lee nada de fuera; con ella, un error al leer el interruptor corta antes de escribir.
        --comprobar regenera ejemplos/entradas/*.json y falla si no coincide con ejemplos/salidas/normal/ (y con ejemplos/salidas/a-trazos/).

        Códigos de salida: 0 bien; 1 error al escribir; 2 uso incorrecto; 3 datos no válidos (un libro o una lista).
        TXT;

    /**
     * @param list<string> $argumentos los argumentos, sin el nombre del script
     * @param callable(string): void $salida recibe lo que se imprime
     * @param callable(string): void $errores recibe los mensajes de error
     * @return int código de salida: 0 bien, 1 error al escribir, 2 uso incorrecto, 3 datos no válidos
     */
    public static function ejecutar(array $argumentos, string $raiz, callable $salida, callable $errores): int
    {
        try {
            $opciones = Opciones::desdeArgumentos($argumentos, $raiz);
            if ($opciones->ayuda) {
                $salida(self::USO . "\n");

                return 0;
            }
            Fuentes::usarExtras($opciones->extra ?? Rutas::extras());
            if ($opciones->comprobar) {
                return ComprobarEjemplos::ejecutar($raiz, $salida, $errores);
            }

            // Las piezas ocultas se calculan antes de escribir nada: un interruptor ilegible no deja la salida a medias.
            return self::generar($opciones, self::piezasOcultas($opciones->interruptores), $salida, $errores);
        } catch (UsoIncorrecto $error) {
            return self::uso($errores, $error->getMessage());
        } catch (\InvalidArgumentException $error) {
            // Datos que no valen (un libro, una lista, una opción): se pueden corregir sin tocar el programa.
            $errores('Error: ' . $error->getMessage() . "\n");

            return 3;
        } catch (\Throwable $error) {
            $errores('Error: ' . $error->getMessage() . "\n");

            return 1;
        }
    }

    /**
     * Los archivos de pieza que apagan los interruptores, o nada si no se pidió leerlos.
     *
     * @return list<string>
     * @throws UsoIncorrecto si el interruptor no se puede leer
     */
    private static function piezasOcultas(?string $carpeta): array
    {
        if ($carpeta === null) {
            return [];
        }
        try {
            return PiezasSegunInterruptores::ocultas($carpeta);
        } catch (\Throwable $error) {
            throw new UsoIncorrecto('--interruptores: ' . $error->getMessage());
        }
    }

    /** @param callable(string): void $errores */
    private static function uso(callable $errores, string $motivo): int
    {
        $errores("$motivo\n\n" . self::USO . "\n");

        return 2;
    }

    /**
     * @param callable(string): void $salida
     * @param callable(string): void $errores
     * @param list<string> $ocultas archivos de pieza que no se escriben (los apagados por interruptor)
     */
    private static function generar(Opciones $opciones, array $ocultas, callable $salida, callable $errores): int
    {
        // Se leen todos antes de escribir: un libro roto o repetido no deja la salida a medias.
        $omitidas = [];
        $libros = self::leerLibros($opciones, $errores, $omitidas);
        $avisos = self::avisar($libros, $opciones->trazos, $errores);

        $manifiesto = new Manifiesto($omitidas);
        foreach ($libros as $libro) {
            $carpeta = "{$opciones->carpeta}/{$libro->id}";
            $alDia = $opciones->incremental && Generador::sinCambios($libro, $carpeta, $opciones->trazos, $ocultas);
            $archivos = $alDia ? array_map('basename', glob("$carpeta/*.{svg,txt}", GLOB_BRACE) ?: []) : Generador::escribir($libro, $carpeta, $opciones->trazos, $ocultas);
            $manifiesto->agregar($libro, $carpeta, $alDia, self::tamanos($carpeta, $archivos), $avisos[$libro->id]);
            if (!$opciones->json) {
                $salida("$carpeta: " . ($alDia ? 'sin cambios' : implode(', ', $archivos)) . "\n");
            }
        }

        if ($opciones->indice) {
            Archivos::crearCarpeta($opciones->carpeta);
            Archivos::guardar("{$opciones->carpeta}/indice.svg", HojaDeContactos::svg(array_values($libros)));
        }
        if ($opciones->manifiesto) {
            Archivos::guardar("{$opciones->carpeta}/manifiesto.json", $manifiesto->json());
        }
        if ($opciones->json) {
            $salida($manifiesto->json());
        } elseif ($manifiesto->cuantos() > 1 || $opciones->incremental) {
            $salida($manifiesto->resumen());
        }

        return 0;
    }

    /**
     * Los avisos de cada libro, que también salen por la salida de errores.
     *
     * @param array<string, Libro> $libros
     * @param callable(string): void $errores
     * @return array<string, list<string>> por id de libro
     */
    private static function avisar(array $libros, bool $trazos, callable $errores): array
    {
        $avisos = [];
        foreach ($libros as $libro) {
            $avisos[$libro->id] = Generador::avisos($libro, $trazos);
            foreach ($avisos[$libro->id] as $aviso) {
                $errores("Aviso, {$libro->id}: $aviso\n");
            }
        }

        return $avisos;
    }

    /**
     * El tamaño en bytes de cada archivo de la carpeta.
     *
     * @param list<string> $archivos
     * @return array<string, int>
     */
    private static function tamanos(string $carpeta, array $archivos): array
    {
        $tamanos = [];
        foreach ($archivos as $archivo) {
            $tamanos[$archivo] = (int) filesize("$carpeta/$archivo");
        }

        return $tamanos;
    }

    /**
     * Los libros de los archivos JSON y de las listas, por su id. Dos con el mismo id escribirían en la misma carpeta: es un error.
     *
     * @param callable(string): void $errores
     * @param list<string> $omitidas las filas de lista que se saltaron (con `--omitir-errores`); se llena aquí
     * @return array<string, Libro>
     */
    private static function leerLibros(Opciones $opciones, callable $errores, array &$omitidas): array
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

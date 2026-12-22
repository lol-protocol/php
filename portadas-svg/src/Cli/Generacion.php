<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Salida\HojaDeContactos;

/** La escritura de los libros pedidos: avisos, piezas, índice y manifiesto. */
final class Generacion
{
    /**
     * @param callable(string): void $salida
     * @param callable(string): void $errores
     * @param list<string> $ocultas archivos de pieza que no se escriben (los apagados por interruptor)
     */
    public static function ejecutar(Opciones $opciones, array $ocultas, callable $salida, callable $errores): int
    {
        // Se leen todos antes de escribir: un libro roto o repetido no deja la salida a medias.
        $omitidas = [];
        $libros = LibrosPedidos::leer($opciones, $errores, $omitidas);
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
}

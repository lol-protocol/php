<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Generador;
use PortadasSvg\Salida\HojaDeContactos;
use PortadasSvg\Texto\Fuentes;

/**
 * Línea de comandos del generador. `bin/generar.php` solo la llama: así se puede probar sin lanzar
 * procesos.
 */
final class Cli
{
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
                $salida(Ayuda::USO . "\n");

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
        $errores("$motivo\n\n" . Ayuda::USO . "\n");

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

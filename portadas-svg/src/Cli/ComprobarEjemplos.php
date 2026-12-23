<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Generador;

/**
 * `--comprobar`: regenera los libros de `ejemplos/entradas/*.json` en una carpeta temporal y los compara con lo guardado en
 * `ejemplos/salidas/normal/` (con la fuente incrustada) y, si existe la carpeta del libro, en `ejemplos/salidas/a-trazos/`.
 */
final class ComprobarEjemplos
{
    /** Modo de la salida guardada (su carpeta en `ejemplos/salidas/`) => si lleva el texto a trazos. */
    private const MODOS = ['normal' => false, 'a-trazos' => true];

    /**
     * @param callable(string): void $salida
     * @param callable(string): void $errores
     * @return int 0 si todo está al día, 1 si algo difiere
     */
    public static function ejecutar(string $raiz, callable $salida, callable $errores): int
    {
        $temporal = sys_get_temp_dir() . '/portadas-svg-' . bin2hex(random_bytes(4));
        try {
            $diferencias = self::comparar($raiz, $temporal);
        } finally {
            if (is_dir($temporal)) {
                Archivos::borrarDirectorio($temporal);
            }
        }

        if ($diferencias !== []) {
            $errores("ejemplos/salidas no coincide con el generador. Para regenerarlo:\n"
                . "  php bin/generar.php ejemplos/entradas/*.json --salida=ejemplos/salidas/normal\n"
                . "  php bin/generar.php ejemplos/entradas/*.json --trazos --salida=ejemplos/salidas/a-trazos   (si cambió esa carpeta)\n"
                . "Diferencias:\n  " . implode("\n  ", $diferencias) . "\n");

            return 1;
        }
        $salida("ejemplos/salidas al día.\n");

        return 0;
    }

    /**
     * Genera cada ejemplo en `$temporal` y lo compara con lo guardado, en cada modo.
     *
     * @return list<string>
     */
    private static function comparar(string $raiz, string $temporal): array
    {
        $diferencias = [];
        foreach (glob(Rutas::ejemplos($raiz) . '/*.json') ?: [] as $ruta) {
            $libro = Libro::desdeArchivo($ruta);
            foreach (self::MODOS as $guardada => $trazos) {
                $esperada = Rutas::salidaDeEjemplos($raiz, $guardada) . "/{$libro->id}";
                // Cada ejemplo con la fuente incrustada, y con el texto a trazos solo si hay carpeta guardada de ese modo.
                if ($trazos && !is_dir($esperada)) {
                    continue;
                }
                $generada = "$temporal/$guardada/{$libro->id}";
                $generados = Generador::escribir($libro, $generada, $trazos);
                foreach (self::diferencias($guardada, $libro->id, $esperada, $generada, $generados) as $diferencia) {
                    $diferencias[] = $diferencia;
                }
            }
        }

        return $diferencias;
    }

    /**
     * Los archivos de un libro que no coinciden con lo guardado: los que cambiaron o faltan, y los que sobran.
     *
     * @param list<string> $generados nombres de los archivos que escribió el generador
     * @return list<string>
     */
    private static function diferencias(string $guardada, string $id, string $esperada, string $generada, array $generados): array
    {
        $diferencias = [];
        foreach ($generados as $archivo) {
            if (Archivos::leerONulo("$esperada/$archivo") !== Archivos::leerONulo("$generada/$archivo")) {
                $diferencias[] = "$guardada/$id/$archivo";
            }
        }
        foreach (glob("$esperada/*") ?: [] as $guardado) {
            if (!in_array(basename($guardado), $generados, true)) {
                $diferencias[] = "$guardada/$id/" . basename($guardado) . ' (sobra)';
            }
        }

        return $diferencias;
    }
}

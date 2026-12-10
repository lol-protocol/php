<?php

declare(strict_types=1);

namespace PortadasSvg;

/**
 * `--comprobar`: regenera los libros de `ejemplos/*.json` en una carpeta temporal y los compara con lo guardado en
 * `ejemplos/salida/` (con la fuente incrustada) y, si existe la carpeta del libro, en `ejemplos/salida-trazos/` (a trazos).
 */
final class ComprobarEjemplos
{
    /** Carpeta guardada => si esa salida lleva el texto a trazos. */
    private const MODOS = ['salida' => false, 'salida-trazos' => true];

    /**
     * @param callable(string): void $salida
     * @param callable(string): void $errores
     * @return int 0 si todo está al día, 1 si algo difiere
     */
    public static function ejecutar(string $raiz, callable $salida, callable $errores): int
    {
        $temporal = sys_get_temp_dir() . '/portadas-svg-' . bin2hex(random_bytes(4));
        $diferencias = [];

        try {
            foreach (glob("$raiz/ejemplos/*.json") ?: [] as $ruta) {
                $libro = Libro::desdeArchivo($ruta);
                foreach (self::MODOS as $guardada => $trazos) {
                    $esperada = "$raiz/ejemplos/$guardada/{$libro->id}";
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
        } finally {
            if (is_dir($temporal)) {
                Archivos::borrarDirectorio($temporal);
            }
        }

        if ($diferencias !== []) {
            $errores("ejemplos/salida no coincide con el generador. Para regenerarlo:\n"
                . "  php bin/generar.php ejemplos/*.json --salida=ejemplos/salida\n"
                . "  php bin/generar.php ejemplos/*.json --trazos --salida=ejemplos/salida-trazos   (si cambió esa carpeta)\n"
                . "Diferencias:\n  " . implode("\n  ", $diferencias) . "\n");

            return 1;
        }
        $salida("ejemplos/salida al día.\n");

        return 0;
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

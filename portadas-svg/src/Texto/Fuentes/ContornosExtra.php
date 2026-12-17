<?php

declare(strict_types=1);

namespace PortadasSvg\Texto\Fuentes;

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Texto\Anchos;

/**
 * Los contornos de letras y palabras que quien usa el generador pone en `datos/extra/` (o en otra carpeta, con
 * `--extra`) para lo que las fuentes del proyecto no tienen: chino, japonés, hebreo, árabe… Son datos dinámicos: los
 * produce `herramientas/glifos-extra.py` a partir de una fuente que ya tenga la persona. Solo se dibujan con el texto a
 * trazos, y con ellos se mide el texto. Detrás van los paquetes de japonés, coreano y chino que trae el proyecto en
 * `fuentes/cjk/`, para que un título en esos alfabetos no necesite fuente propia.
 */
final class ContornosExtra
{
    /** Carpeta en uso: la que se pidió con `usar` o, si no, la del proyecto. */
    private static ?string $carpeta = null;
    /** @var array<int, array{int, string}>|null */
    private static ?array $letras = null;
    /** @var array<string, array{int, bool, list<array{int, int, string}>}>|null */
    private static ?array $palabras = null;

    /**
     * Usa otra carpeta de contornos extra. Cada `.json` de la carpeta es un `{"código": [avance, "trazado"]}` como los de
     * `fuentes/contornos/`, y cada `.formas.json`, palabras ya compuestas.
     */
    public static function usar(string $carpeta): void
    {
        self::$carpeta = $carpeta;
        self::$letras = null;
        self::$palabras = null;
        Anchos::reiniciar();
    }

    /**
     * Las letras extra, por código: su avance y su trazado.
     *
     * @return array<int, array{int, string}>
     */
    public static function letras(): array
    {
        if (self::$letras !== null) {
            return self::$letras;
        }
        $letras = [];
        $archivos = array_filter(glob(self::carpeta() . '/*.json') ?: [], static fn (string $archivo): bool => !str_ends_with($archivo, '.formas.json'));
        sort($archivos);
        foreach ($archivos as $archivo) {
            $datos = json_decode((string) file_get_contents($archivo), true, 4);
            if (!is_array($datos)) {
                throw new \RuntimeException("$archivo no es un JSON de letras. Se genera con herramientas/glifos-extra.py.");
            }
            foreach ($datos as $codigo => $letra) {
                if (is_array($letra) && is_int($letra[0] ?? null) && is_string($letra[1] ?? null)) {
                    $letras[(int) $codigo] ??= [$letra[0], $letra[1]];
                }
            }
        }

        // Al final, los paquetes de japonés, coreano y chino del proyecto: lo que la persona puso manda sobre ellos.
        foreach (self::paquetes() as $codigo => $letra) {
            $letras[$codigo] ??= $letra;
        }

        return self::$letras = $letras;
    }

    /**
     * Las letras de los paquetes `fuentes/cjk/*.json.gz` (japonés, coreano y chino), por código. Cada uno trae un código
     * una sola vez, así que el orden de los archivos solo decide si alguna vez se repite.
     *
     * @return array<int, array{int, string}>
     */
    private static function paquetes(): array
    {
        $letras = [];
        $archivos = glob(Rutas::cjk() . '/*.json.gz') ?: [];
        sort($archivos);
        foreach ($archivos as $archivo) {
            $json = gzdecode((string) file_get_contents($archivo));
            $datos = $json === false ? null : json_decode($json, true, 4);
            if (!is_array($datos)) {
                throw new \RuntimeException("$archivo no es un paquete de letras. Se genera con herramientas/paquete-cjk.py.");
            }
            foreach ($datos as $codigo => $letra) {
                if (is_array($letra) && is_int($letra[0] ?? null) && is_string($letra[1] ?? null)) {
                    $letras[(int) $codigo] ??= [$letra[0], $letra[1]];
                }
            }
        }

        return $letras;
    }

    /**
     * Palabras compuestas de antemano con HarfBuzz (árabe, devanagari, hebreo…), de los `*.formas.json` de la carpeta: por
     * palabra, su avance, si es de derecha a izquierda y sus letras ya colocadas (x, y y trazado). Las genera
     * `herramientas/glifos-extra.py --formas`.
     *
     * @return array<string, array{int, bool, list<array{int, int, string}>}>
     */
    public static function palabras(): array
    {
        if (self::$palabras !== null) {
            return self::$palabras;
        }
        $palabras = [];
        $archivos = glob(self::carpeta() . '/*.formas.json') ?: [];
        sort($archivos);
        foreach ($archivos as $archivo) {
            $datos = json_decode((string) file_get_contents($archivo), true, 6);
            if (!is_array($datos)) {
                throw new \RuntimeException("$archivo no es un JSON de palabras. Se genera con herramientas/glifos-extra.py --formas.");
            }
            foreach ($datos as $palabra => $forma) {
                if (!is_array($forma) || !is_int($forma[0] ?? null) || !is_array($forma[2] ?? null)) {
                    throw new \RuntimeException("$archivo: la palabra «{$palabra}» no tiene el formato [avance, derecha_a_izquierda, letras].");
                }
                $letras = [];
                foreach ($forma[2] as $letra) {
                    if (!is_array($letra) || !is_int($letra[0] ?? null) || !is_int($letra[1] ?? null) || !is_string($letra[2] ?? null)) {
                        throw new \RuntimeException("$archivo: una letra de «{$palabra}» no es [x, y, trazado].");
                    }
                    $letras[] = [$letra[0], $letra[1], $letra[2]];
                }
                $palabras[(string) $palabra] ??= [$forma[0], (bool) ($forma[1] ?? false), $letras];
            }
        }

        return self::$palabras = $palabras;
    }

    /** Una huella del contenido de la carpeta, para saber si cambió desde la última vez que se escribió un libro. */
    public static function huella(): string
    {
        $archivos = glob(self::carpeta() . '/*.json') ?: [];
        sort($archivos);

        return md5(implode('|', array_map(static fn (string $archivo): string => basename($archivo) . ':' . md5_file($archivo), $archivos)));
    }

    private static function carpeta(): string
    {
        return self::$carpeta ?? Rutas::extras();
    }
}

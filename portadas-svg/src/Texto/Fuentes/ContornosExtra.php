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
     * Las letras extra, por código: su avance y su trazado. Primero las de la carpeta (sus `.json`), y al final los
     * paquetes de japonés, coreano y chino del proyecto: lo que la persona puso manda sobre ellos, y entre archivos
     * manda el primero (por orden de nombre).
     *
     * @return array<int, array{int, string}>
     */
    public static function letras(): array
    {
        if (self::$letras !== null) {
            return self::$letras;
        }
        $archivos = array_filter(glob(self::carpeta() . '/*.json') ?: [], static fn (string $archivo): bool => !str_ends_with($archivo, '.formas.json'));
        $paquetes = glob(Rutas::cjk() . '/*.json.gz') ?: [];
        sort($archivos);
        sort($paquetes);
        $letras = [];
        foreach ([...array_map([LectorDeContornos::class, 'letras'], $archivos), ...array_map([LectorDeContornos::class, 'paquete'], $paquetes)] as $deArchivo) {
            $letras += $deArchivo;
        }

        return self::$letras = $letras;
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
        $archivos = glob(self::carpeta() . '/*.formas.json') ?: [];
        sort($archivos);
        $palabras = [];
        foreach ($archivos as $archivo) {
            $palabras += LectorDeContornos::palabras($archivo);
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

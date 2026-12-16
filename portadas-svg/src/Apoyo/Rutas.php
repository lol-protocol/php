<?php

declare(strict_types=1);

namespace PortadasSvg\Apoyo;

/**
 * Dónde está cada cosa del proyecto. Es el único sitio que conoce la distribución de carpetas: el resto del código pide
 * la ruta por lo que es (un catálogo, una tabla, una fuente) y no por dónde está.
 *
 *   datos/catalogos/   datos estáticos escritos a mano: categorías, tradiciones y frases
 *   datos/tablas/      datos estáticos generados por `herramientas/` a partir de las fuentes: anchos, kerning, índice
 *   datos/extra/       datos dinámicos de quien usa el generador: contornos de letras que las fuentes no tienen
 *   fuentes/           binarios estáticos: las fuentes cortadas (woff2/), sus contornos (contornos/) y sus licencias
 *   ejemplos/          libros de ejemplo (entradas/) y lo que el generador escribe con ellos (salidas/)
 *   salida/            lo que escribe el generador por defecto (dinámico, fuera de git)
 */
final class Rutas
{
    /** La carpeta del proyecto (la que tiene `composer.json`). */
    public static function raiz(): string
    {
        return dirname(__DIR__, 2);
    }

    /** Un catálogo escrito a mano (`categorias`, `tradiciones`, `frases`), con su extensión. */
    public static function catalogo(string $nombre): string
    {
        return self::raiz() . "/datos/catalogos/$nombre.json";
    }

    /** Una tabla generada por `herramientas/` (`anchos.json`, `indice-de-fuentes.json`, `kerning.json.gz`). */
    public static function tabla(string $archivo): string
    {
        return self::raiz() . "/datos/tablas/$archivo";
    }

    /** Los paquetes de contornos de japonés, coreano y chino que incluye el proyecto (`herramientas/paquete-cjk.py`). */
    public static function cjk(): string
    {
        return self::raiz() . '/fuentes/cjk';
    }

    /** El esquema JSON del libro, que genera `bin/esquema.php`. */
    public static function esquema(): string
    {
        return self::raiz() . '/datos/esquema/libro.schema.json';
    }

    /** La carpeta de los contornos de letras de quien usa el generador, cuando no se da otra. */
    public static function extras(): string
    {
        return self::raiz() . '/datos/extra';
    }

    /** Una fuente cortada en trozos (`serif-normal-400-basico.woff2`). */
    public static function fuente(string $archivo): string
    {
        return self::raiz() . "/fuentes/woff2/$archivo";
    }

    /** Los contornos de las letras de un trozo de fuente: el mismo nombre con `.json.gz`. */
    public static function contornos(string $archivoDeFuente): string
    {
        return self::raiz() . '/fuentes/contornos/' . preg_replace('/\.woff2$/', '.json.gz', $archivoDeFuente);
    }

    /** Un archivo de licencia u origen de las fuentes (`ORIGEN.md`, `LICENCIA-inter.txt`). */
    public static function licencia(string $archivo): string
    {
        return self::raiz() . "/fuentes/licencias/$archivo";
    }

    /** Los libros de ejemplo, en la carpeta de `raiz` (el proyecto, o la de unas pruebas). */
    public static function ejemplos(string $raiz): string
    {
        return "$raiz/ejemplos/entradas";
    }

    /** Lo que el generador escribió con los ejemplos: `normal` (con la fuente incrustada) o `a-trazos`. */
    public static function salidaDeEjemplos(string $raiz, string $modo): string
    {
        return "$raiz/ejemplos/salidas/$modo";
    }

    /** La carpeta donde se escribe cuando no se pide otra. */
    public static function salidaPorDefecto(string $raiz): string
    {
        return "$raiz/salida";
    }
}

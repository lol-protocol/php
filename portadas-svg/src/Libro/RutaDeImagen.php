<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Apoyo\Archivos;

/**
 * La ilustración o el logo de un libro: la ruta de un archivo que se puede incrustar en el SVG. Se comprueba antes de
 * dibujar, para que un archivo que falta, que pesa demasiado o que no es una imagen falle con un mensaje claro y no a medio
 * escribir.
 */
final class RutaDeImagen
{
    /** Tamaño máximo de una imagen, en bytes. */
    private const MAXIMO = 2_000_000;
    /** Extensión => tipo, de los formatos que se incrustan. */
    public const TIPOS = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp'];
    /**
     * Lo que un SVG no puede llevar para incrustarse: scripts, manejadores `on…`, enlaces a otros archivos
     * (`href`, `url(...)`, `@import`), entidades y `javascript:`. Un visor que dibuje la imagen no debe cargar nada de fuera.
     */
    private const SVG_PROHIBIDO = '/<script|\son[a-z]+\s*=|(?:xlink:)?href\s*=\s*["\'](?!#|data:)|url\(\s*["\']?(?!#|data:)|@import|<!ENTITY|javascript:/i';

    /** El tipo (`image/png`…) que dice la extensión de la ruta, o null si no es un formato que se incruste. */
    public static function tipoDe(string $ruta): ?string
    {
        return self::TIPOS[strtolower(pathinfo($ruta, PATHINFO_EXTENSION))] ?? null;
    }

    /**
     * La ruta absoluta de la imagen del campo, o null si el libro no la trae.
     *
     * @throws \InvalidArgumentException con el id del libro, si el archivo no sirve
     */
    public static function leer(Campos $campos, string $campo): ?string
    {
        $ruta = $campos->cadena($campo);
        if ($ruta === '') {
            return null;
        }
        $tipo = self::tipoDe($ruta) ?? throw $campos->error("'$campo' debe ser un archivo " . implode(', ', array_keys(self::TIPOS)) . ", no «{$ruta}».");
        if (!is_file($ruta) || !is_readable($ruta)) {
            throw $campos->error("'$campo': no existe o no se puede leer «{$ruta}».");
        }
        if (filesize($ruta) > self::MAXIMO) {
            throw $campos->error("'$campo' pesa " . round((int) filesize($ruta) / 1_000_000, 1) . ' MB y el máximo es ' . self::MAXIMO / 1_000_000 . ' MB.');
        }
        if ($tipo === 'image/svg+xml' && preg_match(self::SVG_PROHIBIDO, (string) Archivos::leerONulo($ruta)) === 1) {
            throw $campos->error("'$campo' es un SVG con scripts o con enlaces a otros archivos: no se incrusta.");
        }

        return realpath($ruta) ?: $ruta;
    }
}

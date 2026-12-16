<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lista;

use PortadasSvg\Apoyo\Nombres;

/**
 * Las columnas que admite una lista de libros y cómo se reconocen en la fila de encabezados. Los encabezados no
 * distinguen mayúsculas ni tildes (`Título` es `titulo`) y pueden ir en cualquier orden.
 */
final class ColumnasDeLista
{
    /** Columnas de texto que pasan tal cual al libro. */
    public const TEXTO = [
        'titulo', 'subtitulo', 'autor', 'traductor', 'epoca', 'tradicion', 'categoria', 'isbn',
        'editorial', 'coleccion', 'cita', 'contratapa', 'solapa_portada', 'solapa_contratapa', 'plantilla', 'idioma', 'lomo_direccion', 'tema', 'volumen', 'issn', 'complemento', 'imagen', 'logo', 'formato',
    ];
    /** Columnas numéricas: medidas en mm y la opacidad de la imagen (0 a 1). */
    public const MEDIDAS = ['solapas_mm', 'lomo_mm', 'sangrado_mm', 'grosor_hoja_mm', 'imagen_opacidad'];
    /** Columnas de medidas en mm que van dentro de `formato`. */
    public const FORMATO = ['ancho_mm', 'alto_mm'];
    /** Columnas del degradado del fondo: la lista de colores (o «auto»), el tipo y el ángulo. */
    public const DEGRADADO = ['degradado', 'degradado_tipo', 'degradado_angulo'];
    /** Columnas de color, que van a `colores`. */
    public const COLORES = ['fondo', 'texto', 'acento'];
    /** Obligatorias: tienen que estar en los encabezados. */
    public const OBLIGATORIAS = ['titulo', 'autor'];

    /**
     * Todas las columnas válidas, con las dos que tienen tratamiento propio (`id` y `paginas`).
     *
     * @return list<string>
     */
    public static function validas(): array
    {
        return [...self::TEXTO, ...self::MEDIDAS, ...self::FORMATO, ...self::DEGRADADO, ...self::COLORES, 'id', 'paginas'];
    }

    /**
     * El nombre normalizado de cada columna de la fila de encabezados.
     *
     * @param list<string|null> $celdas
     * @return list<string>
     * @throws \InvalidArgumentException si falta una obligatoria, hay una repetida o una desconocida
     */
    public static function leer(array $celdas, string $ruta): array
    {
        $validas = self::validas();
        $nombres = [];
        $desconocidas = [];
        foreach ($celdas as $celda) {
            $nombre = str_replace(' ', '_', Nombres::plegar((string) $celda));
            if (!in_array($nombre, $validas, true)) {
                $desconocidas[] = (string) $celda;
            } elseif (in_array($nombre, $nombres, true)) {
                throw new \InvalidArgumentException("$ruta: la columna '$nombre' está repetida.");
            }
            $nombres[] = $nombre;
        }
        if ($desconocidas !== []) {
            throw new \InvalidArgumentException("$ruta: columnas que no conozco: " . implode(', ', array_map(static fn (string $nombre): string => "«{$nombre}»", $desconocidas)) . '. Las válidas son: ' . implode(', ', $validas) . '.');
        }
        foreach (self::OBLIGATORIAS as $obligatoria) {
            if (!in_array($obligatoria, $nombres, true)) {
                throw new \InvalidArgumentException("$ruta: falta la columna '$obligatoria' en la fila de encabezados.");
            }
        }

        return $nombres;
    }
}

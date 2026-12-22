<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Esquema\EsquemaDeColores;
use PortadasSvg\Libro\Esquema\EsquemaDeMedidas;
use PortadasSvg\Libro\Esquema\EsquemaDeTextos;

/**
 * El esquema JSON (draft 2020-12) del archivo de un libro, armado con los mismos límites, listas y catálogos que usan los
 * lectores: así no se desfasa. Sirve para que un editor (VS Code, por ejemplo) autocomplete y marque errores mientras se
 * escribe el JSON; `bin/esquema.php` lo guarda en `datos/esquema/libro.schema.json`. Lo que el esquema no puede decir (que
 * un ISBN cuadre, que un texto contraste con el fondo) lo sigue revisando el generador.
 */
final class EsquemaJson
{
    /** @return array<string, mixed> */
    public static function construir(): array
    {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'title' => 'Libro de portadas-svg',
            'description' => 'Los datos de un libro: de ellos salen la portada, la contratapa, el lomo y la cubierta completa.',
            'type' => 'object',
            'required' => ['titulo', 'autor'],
            'additionalProperties' => false,
            'properties' => ['$schema' => ['type' => 'string']] + EsquemaDeTextos::propiedades() + EsquemaDeMedidas::propiedades() + self::clasificacion() + EsquemaDeColores::propiedades(),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function clasificacion(): array
    {
        return [
            'plantilla' => ['enum' => array_keys(Plantilla::disponibles()), 'default' => 'clasica'],
            'tradicion' => ['type' => 'string', 'examples' => array_column(Catalogo::tradiciones(), 'slug'), 'description' => 'Un slug o un nombre de datos/catalogos/tradiciones.json.'],
            'categoria' => ['type' => 'string', 'examples' => array_column(Catalogo::categorias(), 'slug'), 'description' => 'Un slug o un nombre de datos/catalogos/categorias.json.'],
        ];
    }

    /**
     * Un patrón que acepta cualquiera de las palabras sin distinguir mayúsculas (JSON Schema no tiene la marca `i`):
     * `novela` pasa a `^(?:[Nn][Oo][Vv][Ee][Ll][Aa])$`.
     *
     * @param list<string> $palabras
     */
    public static function sinDistinguirMayusculas(array $palabras): string
    {
        $alternativas = array_map(
            static fn (string $palabra): string => implode('', array_map(static fn (string $letra): string => ctype_alpha($letra) ? '[' . strtoupper($letra) . strtolower($letra) . ']' : $letra, str_split($palabra))),
            $palabras,
        );

        return '^(?:' . implode('|', $alternativas) . ')$';
    }

    /** El esquema como el texto que se guarda en `datos/esquema/libro.schema.json`. */
    public static function texto(): string
    {
        return json_encode(self::construir(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }
}

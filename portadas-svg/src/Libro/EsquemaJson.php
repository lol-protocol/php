<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Lectura\LectorDeColores;
use PortadasSvg\Libro\Lectura\LectorDeFormato as Formatos;
use PortadasSvg\Libro\Lectura\LectorDeTextos;

/**
 * El esquema JSON (draft 2020-12) del archivo de un libro, armado con los mismos límites, listas y catálogos que usan los
 * lectores: así no se desfasa. Sirve para que un editor (VS Code, por ejemplo) autocomplete y marque errores mientras se
 * escribe el JSON; `bin/esquema.php` lo guarda en `datos/esquema/libro.schema.json`. Lo que el esquema no puede decir (que
 * un ISBN cuadre, que un texto contraste con el fondo) lo sigue revisando el generador.
 */
final class EsquemaJson
{
    private const COLOR = '^#[0-9a-fA-F]{6}$';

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
            'properties' => ['$schema' => ['type' => 'string']] + self::textos() + self::medidas() + self::clasificacion() + self::colores(),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private static function textos(): array
    {
        $propiedades = [];
        foreach (LectorDeTextos::MAXIMOS as $campo => $maximo) {
            $propiedades[$campo] = ['type' => 'string', 'maxLength' => $maximo];
        }
        $propiedades['titulo']['minLength'] = 1;
        $propiedades['autor']['minLength'] = 1;
        foreach (['volumen', 'imagen', 'logo'] as $campo) {
            $propiedades[$campo] = ['type' => 'string', 'maxLength' => LectorDeTextos::MAXIMO_POR_DEFECTO];
        }
        $propiedades['imagen']['description'] = 'Ruta de un SVG, PNG, JPG, GIF o WebP (de hasta 2 MB), respecto a la carpeta de este archivo.';
        $propiedades['logo']['description'] = 'Logo de la editorial: igual que `imagen`.';
        $propiedades['issn']['description'] = 'Sin ISBN válido, se dibuja su EAN-13 (prefijo 977).';
        $propiedades['complemento']['description'] = 'Complemento de las barras: 5 dígitos (precio) o 2 (número de la revista).';
        $propiedades['complemento']['pattern'] = '^(\\d{2}|\\d{5})?$';
        $propiedades['idioma'] = ['type' => 'string', 'pattern' => '^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$', 'default' => 'es', 'description' => 'Código BCP 47 del texto de la cubierta: es, en, pt-BR…'];

        return $propiedades;
    }

    /** @return array<string, array<string, mixed>> */
    private static function medidas(): array
    {
        $mm = static fn (float $minimo, float $maximo): array => ['type' => 'number', 'minimum' => $minimo, 'maximum' => $maximo];

        return [
            'paginas' => ['type' => 'number', 'minimum' => 2, 'description' => 'Con el grosor de la hoja da el ancho del lomo.'],
            'formato' => ['oneOf' => [
                ['type' => 'string', 'pattern' => self::sinDistinguirMayusculas(array_keys(Formatos::FORMATOS)), 'description' => 'Un formato con nombre: ' . implode(', ', array_keys(Formatos::FORMATOS)) . ' (sin distinguir mayúsculas).'],
                ['type' => 'object', 'additionalProperties' => false, 'properties' => ['ancho_mm' => $mm(Formatos::LADO_MINIMO, Formatos::LADO_MAXIMO) + ['default' => 135], 'alto_mm' => $mm(Formatos::LADO_MINIMO, Formatos::LADO_MAXIMO) + ['default' => 210]]],
            ]],
            'sangrado_mm' => $mm(0, Formatos::SANGRADO_MAXIMO) + ['default' => 3],
            'solapas_mm' => ['oneOf' => [['const' => 0], ['type' => 'number', 'minimum' => Formatos::SOLAPA_MINIMA]], 'default' => 0],
            'lomo_mm' => $mm(0, Formatos::LOMO_MAXIMO) + ['description' => 'Si se da, manda sobre `paginas` y `grosor_hoja_mm`.'],
            'grosor_hoja_mm' => $mm(Formatos::GROSOR_MINIMO, Formatos::GROSOR_MAXIMO) + ['default' => 0.1],
            'lomo_direccion' => ['enum' => Libro::LOMO_DIRECCIONES, 'default' => 'arriba-abajo'],
            'imagen_opacidad' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1, 'default' => Libro::IMAGEN_OPACIDAD],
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

    /** @return array<string, array<string, mixed>> */
    private static function colores(): array
    {
        $color = ['type' => 'string', 'pattern' => self::COLOR];

        return [
            'tema' => ['enum' => LectorDeColores::TEMAS, 'description' => 'Vacío es no pedir ninguno.'],
            'colores' => ['type' => 'object', 'additionalProperties' => false, 'properties' => ['fondo' => $color, 'texto' => $color, 'acento' => $color]],
            'degradado' => ['type' => 'object', 'additionalProperties' => false, 'properties' => [
                'tipo' => ['enum' => ['lineal', 'radial'], 'default' => 'lineal'],
                'angulo' => ['type' => 'number', 'default' => 90],
                'colores' => ['oneOf' => [['const' => 'auto'], ['type' => 'array', 'minItems' => 2, 'maxItems' => 6, 'items' => $color]], 'default' => 'auto'],
            ]],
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

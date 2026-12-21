<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Libro\Catalogo;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Generador;

/** Libros de ejemplo y las listas de libros que recorren las pruebas de geometría. */

/**
 * Libro mínimo válido, con los cambios que pida cada prueba.
 *
 * @param array<string, mixed> $cambios
 */
function libroDeEjemplo(array $cambios = []): Libro
{
    return Libro::desdeArray('prueba', $cambios + ['titulo' => 'Título de prueba', 'autor' => 'Autor de prueba', 'paginas' => 112]);
}

/**
 * El SVG de una pieza (`portada`, `contratapa`, `lomo`…) de un libro de ejemplo con esos cambios: lo escribe en una carpeta
 * temporal con el generador de verdad y lo lee. Para las pruebas que solo miran qué lleva una pieza.
 *
 * @param array<string, mixed> $cambios
 */
function svgDeEjemplo(array $cambios = [], string $pieza = 'portada', bool $trazos = false): string
{
    $svg = '';
    conCarpeta(static function (string $dir) use ($cambios, $pieza, $trazos, &$svg): void {
        escribirDeEjemplo($cambios, $dir, $trazos);
        $svg = leer("$dir/$pieza.svg");
    });

    return $svg;
}

/**
 * Escribe el libro de ejemplo (con estos cambios) en `$dir` y devuelve los archivos escritos.
 *
 * @param array<string, mixed> $cambios
 * @param list<string> $ocultar
 * @return list<string>
 */
function escribirDeEjemplo(array $cambios, string $dir, bool $trazos = false, array $ocultar = []): array
{
    return Generador::escribir(libroDeEjemplo($cambios), $dir, $trazos, $ocultar);
}

/**
 * Cuántas veces sale `$aguja` en una pieza del libro de ejemplo.
 *
 * @param array<string, mixed> $cambios
 */
function ocurrenciasEnSvg(string $aguja, array $cambios = [], string $pieza = 'portada'): int
{
    return substr_count(svgDeEjemplo($cambios, $pieza), $aguja);
}

/**
 * Libro con todos los textos largos, para forzar los ajustes.
 *
 * @param array<string, mixed> $extra
 */
function libroLargo(string $plantilla, float $solapas, array $extra = []): Libro
{
    return Libro::desdeArray('largo', $extra + [
        'titulo' => 'Diálogos de Platón sobre la justicia, el alma, el amor y la ciudad ideal, con notas',
        'subtitulo' => 'Edición con un subtítulo bastante largo para forzar el ajuste',
        'autor' => 'Marco Tulio Cicerón Aureliano de la Academia Nueva y Antigua',
        'traductor' => 'Traductor con un nombre muy largo y varias palabras de más',
        'editorial' => 'Edición de ejemplo para la colección de textos clásicos de dominio público',
        'coleccion' => 'Colección de prueba muy larga',
        'isbn' => '978-84-00-00000-0',
        'cita' => str_repeat('Una cita larga de la propia obra para forzar su ajuste en la contratapa. ', 6),
        'contratapa' => str_repeat('Párrafo de prueba con bastante texto para forzar el ajuste de la contratapa. ', 30),
        'solapa_contratapa' => str_repeat('Solapa con texto largo. ', 40),
        'solapa_portada' => str_repeat('Solapa de la portada con texto largo. ', 40),
        'paginas' => 112,
        'solapas_mm' => $solapas,
        'plantilla' => $plantilla,
    ]);
}

/**
 * Las plantillas que dibujan adornos y se prueban con todos los textos, tradiciones y motivos.
 *
 * @return list<string>
 */
function plantillasConAdornos(): array
{
    return ['clasica', 'sobria', 'tipografica'];
}

/**
 * Los libros con los que se comprueba la disposición: el de textos largos en las dos plantillas, con y sin
 * solapas y con un lomo muy estrecho; los mismos con un título muy corto, y los ejemplos del repositorio.
 *
 * @return list<Libro>
 */
function librosParaGeometria(): array
{
    $libros = [];
    foreach (plantillasConAdornos() as $plantilla) {
        foreach ([0.0, 90.0] as $solapas) {
            // Sin tradición y con cada una de las que tienen adorno propio.
            foreach ([null, ...array_column(Catalogo::tradiciones(), 'slug')] as $indice => $tradicion) {
                // Cada libro lleva además una categoría distinta, para que los 27 motivos pasen por la contratapa.
                $categoria = ['categoria' => Catalogo::categorias()[$indice % 27]['slug']];
                $propios = ($tradicion === null ? [] : ['tradicion' => $tradicion]) + $categoria;
                $libros[] = libroLargo($plantilla, $solapas, $propios);
                $libros[] = libroLargo($plantilla, $solapas, ['lomo_mm' => 3.2] + $propios);
                $libros[] = libroLargo($plantilla, $solapas, ['titulo' => 'Hola', 'cita' => 'Una frase corta.'] + $propios);
                $libros[] = libroLargo($plantilla, $solapas, ['cita' => 'Una cita de tamaño mediano que ocupa dos o tres líneas.'] + $propios);
            }
        }
    }
    foreach (glob(Rutas::ejemplos(dirname(__DIR__)) . '/*.json') ?: [] as $ruta) {
        $libros[] = Libro::desdeArchivo($ruta);
    }

    return $libros;
}

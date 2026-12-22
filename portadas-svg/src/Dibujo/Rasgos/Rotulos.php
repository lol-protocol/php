<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Apoyo\Mayusculas;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Frases;
use PortadasSvg\Libro\Libro;

/**
 * Los rótulos de una portada: el autor, el traductor, el volumen, la cita y el pie con la editorial (el texto en sí lo escribe `Parrafos`).
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus demás ayudas.
 */
trait Rotulos
{
    /** Rótulo del traductor: tamaño máximo y mínimo, el mismo en todas las plantillas. */
    protected const TRADUCTOR_TAMANO_MAX = 3.4;

    protected const TRADUCTOR_TAMANO_MIN = 2.4;

    /** Pie con la editorial de la portada: cuánto baja su línea base bajo el margen inferior, igual en las plantillas que lo usan. */
    protected const PIE_BAJO_EL_MARGEN = 4.0;

    /**
     * Atributos de la letra de la cita de la contratapa: cursiva en la serif. La plantilla sans la escribe en
     * redonda, porque no incrusta su cursiva.
     *
     * @return array<string, string>
     */
    protected function estiloDeCita(): array
    {
        return $this->familia() === 'serif' ? ['font-style' => 'italic'] : [];
    }

    /** «Vol. 3» en el idioma del libro, o vacío si no es de una serie. */
    protected function rotuloDeVolumen(Libro $libro): string
    {
        return $libro->textos->volumen === '' ? '' : Frases::texto($libro->idioma, 'volumen', ['n' => $libro->textos->volumen]);
    }

    /**
     * El autor en mayúsculas de su idioma, espaciado, en una línea que cabe en `ancho`.
     *
     * @param array{float, float, float} $tamano tamaño máximo, tamaño mínimo y espaciado entre letras (mm)
     * @param array<string, float|int|string> $extra atributos extra, como font-weight
     */
    protected function rotuloDelAutor(Libro $libro, float $x, float $y, float $ancho, array $tamano, string $anclaje, string $color, array $extra = []): string
    {
        return $this->rotulo(Mayusculas::de($libro->textos->autor, $libro->idioma), $x, $y, $ancho, $tamano[0], $tamano[1], $anclaje, $color, ['letter-spacing' => $tamano[2]] + $extra);
    }

    /**
     * El autor en mayúsculas espaciadas y, justo debajo, «Traducción de …» (a `$separacion` de su línea base).
     *
     * @param array{float, float, float} $tamano tamaño máximo, tamaño mínimo y espaciado entre letras (mm) del autor
     * @param array<string, float|int|string> $extra atributos extra del autor, como font-weight
     */
    protected function autorYTraductor(Libro $libro, float $x, float $y, float $ancho, array $tamano, string $anclaje, float $separacion, string $color, array $extra = []): string
    {
        return $this->rotuloDelAutor($libro, $x, $y, $ancho, $tamano, $anclaje, $color, $extra)
            . $this->rotuloDelTraductor($libro, $x, $y + $separacion, $ancho, $anclaje);
    }

    /** El pie de la portada: la editorial y la colección en una línea, bajo el margen inferior de `$panel`. */
    protected function pieDeLaPortada(Libro $libro, Rectangulo $panel, float $x, string $anclaje, float $ancho): string
    {
        return $this->editorial($libro, $x, $panel->y + $panel->alto - self::MARGEN + self::PIE_BAJO_EL_MARGEN, $anclaje, $ancho);
    }

    /**
     * «Traducción de …» en una línea que cabe en `ancho`, o vacío si el libro no tiene traductor.
     *
     * @param array<string, float|int|string> $extra atributos extra, como font-style
     */
    protected function rotuloDelTraductor(Libro $libro, float $x, float $y, float $ancho, string $anclaje, array $extra = []): string
    {
        if ($libro->textos->traductor === '') {
            return '';
        }

        return $this->rotulo(Frases::texto($libro->idioma, 'traduccion_rotulo', ['traductor' => $libro->textos->traductor]), $x, $y, $ancho, self::TRADUCTOR_TAMANO_MAX, self::TRADUCTOR_TAMANO_MIN, $anclaje, $libro->colores['texto'], $extra);
    }
}

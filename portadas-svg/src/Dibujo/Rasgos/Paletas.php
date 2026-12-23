<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Degradado;
use PortadasSvg\Libro\Libro;

/**
 * Los colores de una plantilla: los de un libro sin categoría, los de uno con ella (la saturación y la luminosidad de cada color, teñidos del tono de la categoría) y los de los temas claro y oscuro.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus demás ayudas.
 */
trait Paletas
{
    /**
     * Colores de la plantilla para un libro sin categoría. Cada plantilla da los suyos.
     *
     * @var array{fondo: string, texto: string, acento: string}
     */
    protected const COLORES = ['fondo' => Color::BLANCO, 'texto' => Color::NEGRO, 'acento' => Color::NEGRO];

    /**
     * Saturación y luminosidad de cada color para un libro con categoría (el tono lo da la categoría). Cada plantilla da la suya.
     *
     * @var array{fondo: array{float, float}, texto: array{float, float}, acento: array{float, float}}
     */
    protected const PALETA = ['fondo' => [0.3, 0.9], 'texto' => [0.3, 0.1], 'acento' => [0.5, 0.4]];

    /** La paleta del tema claro y la del oscuro, iguales en todas las plantillas. */
    private const TEMA_CLARO = ['fondo' => [0.45, 0.91], 'texto' => [0.35, 0.13], 'acento' => [0.55, 0.33]];

    private const TEMA_OSCURO = ['fondo' => [0.25, 0.12], 'texto' => [0.30, 0.94], 'acento' => [0.55, 0.62]];

    /** @return array{fondo: string, texto: string, acento: string} */
    public function coloresPorDefecto(): array
    {
        return static::COLORES;
    }

    /**
     * Los colores de la plantilla para un libro de la categoría que tiene ese tono (0–360°, ver
     * Catalogo): el mismo estilo de siempre, teñido de ese color.
     *
     * @return array{fondo: string, texto: string, acento: string}
     */
    public function paleta(float $tono): array
    {
        return self::tintar(static::PALETA, $tono);
    }

    /**
     * @param array{fondo: array{float, float}, texto: array{float, float}, acento: array{float, float}} $tabla saturación y luminosidad de cada color
     * @return array{fondo: string, texto: string, acento: string}
     */
    private static function tintar(array $tabla, float $tono): array
    {
        return [
            'fondo' => Color::hsl($tono, $tabla['fondo'][0], $tabla['fondo'][1]),
            'texto' => Color::hsl($tono, $tabla['texto'][0], $tabla['texto'][1]),
            'acento' => Color::hsl($tono, $tabla['acento'][0], $tabla['acento'][1]),
        ];
    }

    /**
     * La paleta de un tono con el tema que pide el libro: `claro` (fondo claro, letra oscura), `oscuro` (al revés) o
     * null, que deja la de la propia plantilla.
     *
     * @return array{fondo: string, texto: string, acento: string}
     */
    public function paletaConTema(float $tono, ?string $tema): array
    {
        return match ($tema) {
            'claro' => self::tintar(self::TEMA_CLARO, $tono),
            'oscuro' => self::tintar(self::TEMA_OSCURO, $tono),
            default => $this->paleta($tono),
        };
    }

    /**
     * Relleno del fondo: el color sólido, o una referencia al degradado de la cubierta. El lomo lo
     * comparte, así que el degradado no se corta en el lomo.
     */
    protected function relleno(Libro $libro): string
    {
        return $libro->degradado === null ? $libro->colores['fondo'] : 'url(#' . Degradado::ID . ')';
    }

    /**
     * Relleno y color del texto del lomo.
     *
     * @return array{fondo: string, texto: string}
     */
    protected function coloresLomo(Libro $libro): array
    {
        return ['fondo' => $this->relleno($libro), 'texto' => $libro->colores['texto']];
    }
}

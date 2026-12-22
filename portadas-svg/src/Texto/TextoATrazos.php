<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Svg;

/**
 * Escribe texto como contornos en lugar de con una fuente (ver `--trazos`): una línea es un grupo escalado al
 * tamaño de letra y cada letra un `<use>` de su trazado, definido una sola vez en `<defs>`. Así la pieza no
 * depende de ninguna fuente y se ve igual en cualquier visor.
 *
 * No aplica kerning, igual que la medida del texto. Una letra que ni las fuentes ni las fuentes extra tienen
 * deja su hueco (con el ancho medio) y no se dibuja. Las palabras compuestas de antemano (árabe, devanagari…)
 * se colocan enteras, y las de derecha a izquierda se ordenan (ver `OrdenVisual`).
 */
final class TextoATrazos
{
    private readonly GlifosUsados $glifos;
    private readonly LineaDeTrazos $linea;
    /** @var array<string, string> letra corta de cada cara usada, para que los identificadores sean cortos */
    private array $caras = [];

    public function __construct()
    {
        $this->glifos = new GlifosUsados();
        $this->linea = new LineaDeTrazos($this->glifos);
    }

    /** Olvida lo usado: se llama al empezar cada pieza. */
    public function reiniciar(): void
    {
        $this->glifos->reiniciar();
        $this->caras = [];
    }

    /** Los contornos que usan las letras de la pieza, una sola vez cada uno, para referirse a ellos con `<use>`. */
    public function defs(): string
    {
        return $this->glifos->defs();
    }

    /**
     * @param list<string> $lineas
     * @param float $espaciado espacio entre letras, en mm
     * @param string $antes transformación previa del grupo, para el texto girado del lomo
     */
    public function escribir(array $lineas, float $x, float $y, float $tamano, string $anclaje, string $color, string $familia, string $estilo, int $peso, MedidorConFuente $medida, float $espaciado, float $interlineado, string $antes = ''): string
    {
        $escala = $tamano / 1000;
        $entreLetras = $espaciado / $escala; // en milésimas de em
        $cara = $this->caras["$familia/$estilo/$peso"] ??= chr(97 + count($this->caras));
        $svg = '';
        foreach ($lineas as $indice => $linea) {
            [$letras, $avance] = $this->linea->letras($linea, $cara, $familia, $estilo, $peso, $medida, $entreLetras);
            if ($letras === '') {
                continue;
            }
            $ancho = $avance * $escala;
            $inicio = match ($anclaje) {
                'middle' => $x - $ancho / 2,
                'end' => $x - $ancho,
                default => $x,
            };
            $base = $y + $indice * $tamano * $interlineado;
            $svg .= Svg::elemento('g', [
                'transform' => $antes . 'translate(' . Svg::n($inicio) . ' ' . Svg::n($base) . ') scale(' . Numeros::sinCeros($escala, 6) . ')',
                'fill' => $color,
            ], "\n" . $letras);
        }

        return $svg;
    }
}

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
 *
 * El `<use>` lleva solo `xlink:href`: Inkscape 1.2 no resuelve un `href` sin prefijo y perdería todo el texto, y los
 * demás visores probados (Chromium, librsvg, resvg, CairoSVG) leen el `xlink:href` sin problema.
 */
final class TextoATrazos
{
    /** @var array<string, string> contornos usados por la pieza en curso, por identificador */
    private array $glifos = [];
    /** @var array<string, string> letra corta de cada cara usada, para que los identificadores sean cortos */
    private array $caras = [];

    /** Olvida lo usado: se llama al empezar cada pieza. */
    public function reiniciar(): void
    {
        $this->glifos = [];
        $this->caras = [];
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
        $formas = Fuentes::formas();

        $svg = '';
        foreach ($lineas as $indice => $linea) {
            $letras = '';
            $avance = 0.0;
            foreach (OrdenVisual::ordenar(Fuentes::trozos($linea, $formas), $formas) as $trozo) {
                if (isset($formas[$trozo])) {
                    [$ancho, , $piezas] = $formas[$trozo];
                    foreach ($piezas as [$px, $py, $contorno]) {
                        $letras .= $this->usar('f' . substr(md5($contorno), 0, 8), $contorno, $avance + $px, $py);
                    }
                    $avance += $ancho;
                    continue;
                }
                $anterior = '';
                foreach (mb_str_split($trozo) as $letra) {
                    $codigo = mb_ord($letra);
                    if ($codigo < 0x20) {
                        $anterior = '';
                        continue;
                    }
                    // El kerning acerca o separa la letra de la anterior, igual que al medir.
                    $avance += $medida->ajuste($anterior, $letra);
                    $anterior = $letra;
                    $contorno = Fuentes::contorno($familia, $estilo, $peso, $codigo);
                    if ($contorno === null) {
                        $avance += $medida->em($letra) * 1000 + $entreLetras;
                        continue;
                    }
                    if ($contorno[1] !== '') {
                        $letras .= $this->usar("g$cara$codigo", $contorno[1], $avance);
                    }
                    $avance += $contorno[0] + $entreLetras;
                }
            }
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

    /** Los contornos que usan las letras de la pieza, una sola vez cada uno, para referirse a ellos con `<use>`. */
    public function defs(): string
    {
        if ($this->glifos === []) {
            return '';
        }
        ksort($this->glifos);
        $trazados = '';
        foreach ($this->glifos as $id => $contorno) {
            $trazados .= Svg::elemento('path', ['id' => $id, 'd' => $contorno]);
        }

        return "<defs>\n" . $trazados . "</defs>\n";
    }

    /** Un `<use>` del contorno con ese identificador, que se anota para `defs()`. */
    private function usar(string $id, string $contorno, float $x, float $y = 0.0): string
    {
        $this->glifos[$id] = $contorno;

        return Svg::elemento('use', ['xlink:href' => "#$id", 'x' => $x] + ($y === 0.0 ? [] : ['y' => $y]));
    }
}

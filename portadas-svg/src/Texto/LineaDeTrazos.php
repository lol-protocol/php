<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

/**
 * Las letras de una línea de texto a trazos: cada una un `<use>` de su contorno, colocadas una tras otra con su
 * kerning y su espaciado, y las palabras compuestas de antemano (árabe, devanagari…) enteras y en orden visual.
 *
 * El `<use>` lleva solo `xlink:href`: Inkscape 1.2 no resuelve un `href` sin prefijo y perdería todo el texto, y los
 * demás visores probados (Chromium, librsvg, resvg, CairoSVG) leen el `xlink:href` sin problema.
 */
final class LineaDeTrazos
{
    public function __construct(private readonly GlifosUsados $glifos)
    {
    }

    /**
     * @param string $cara letra corta de la cara, para identificadores cortos
     * @param float $entreLetras espacio entre letras, en milésimas de em
     * @return array{string, float} los `<use>` y el avance total, en milésimas de em
     */
    public function letras(string $linea, string $cara, LetraDeTrazos $letra, float $entreLetras): array
    {
        $letras = '';
        $avance = 0.0;
        $formas = Fuentes::formas();
        foreach (OrdenVisual::ordenar(Fuentes::trozos($linea, $formas), $formas) as $trozo) {
            if (isset($formas[$trozo])) {
                [$ancho, , $piezas] = $formas[$trozo];
                foreach ($piezas as [$px, $py, $contorno]) {
                    $letras .= $this->glifos->usar('f' . substr(md5($contorno), 0, 8), $contorno, $avance + $px, $py);
                }
                $avance += $ancho;
                continue;
            }
            $anterior = '';
            foreach (mb_str_split($trozo) as $caracter) {
                $codigo = mb_ord($caracter);
                if ($codigo < 0x20) {
                    $anterior = '';
                    continue;
                }
                // El kerning acerca o separa la letra de la anterior, igual que al medir.
                $avance += $letra->medida->ajuste($anterior, $caracter);
                $anterior = $caracter;
                $contorno = Fuentes::contorno($letra->familia, $letra->estilo, $letra->peso, $codigo);
                if ($contorno === null) {
                    $avance += $letra->medida->em($caracter) * 1000 + $entreLetras;
                    continue;
                }
                if ($contorno[1] !== '') {
                    $letras .= $this->glifos->usar("g$cara$codigo", $contorno[1], $avance);
                }
                $avance += $contorno[0] + $entreLetras;
            }
        }

        return [$letras, $avance];
    }
}

<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Adornos\Motivo;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\Fuentes;
use PortadasSvg\Texto\Texto;

/**
 * El lomo de una plantilla: motivo de la categoría y título, autor y volumen girados 90°.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus ayudas de texto y de dibujo.
 */
trait Lomo
{
    use MedidasDelLomo;

    protected function lomo(Libro $libro, Rectangulo $panel): string
    {
        $colores = $this->coloresLomo($libro);
        // El lomo no tiene borde exterior, así que su color llega también al sangrado de arriba y de abajo.
        $fondo = new Rectangulo($panel->x, 0.0, $panel->ancho, $panel->alto + 2 * $libro->formato->sangrado);
        $svg = $this->rectangulo($fondo, ['fill' => $colores['fondo']]);
        if ($panel->ancho < self::LOMO_MINIMO) {
            return $svg;
        }

        [$adornos, $reservado, $conInsignia] = $this->adornosDelLomo($libro, $panel, $colores['texto']);

        return $svg . $adornos . $this->textoDelLomo($libro, $panel, $colores['texto'], $reservado, $conInsignia);
    }

    /**
     * Lo que va en un lomo ancho además del texto: el logo abajo, el motivo de la categoría sobre él y el número del
     * volumen arriba, en grande.
     *
     * @return array{string, float, bool} su SVG, el espacio que ocupan arriba o abajo (el mayor) y si el volumen va en la insignia
     */
    private function adornosDelLomo(Libro $libro, Rectangulo $panel, string $color): array
    {
        $ancho = $panel->ancho >= self::LOMO_MOTIVO_ANCHO_MINIMO;
        $centro = $panel->x + $panel->ancho / 2;
        $radio = $libro->categoria !== null && $ancho ? $panel->ancho * self::LOMO_MOTIVO_RADIO : 0.0;
        $insignia = $libro->textos->volumen !== '' && $ancho ? min($panel->ancho * self::LOMO_VOLUMEN_TAMANO, self::LOMO_VOLUMEN_TAMANO_MAX) : 0.0;
        $logo = $libro->logo !== null && $ancho ? min($panel->ancho * self::LOMO_LOGO_LADO, self::LOMO_LOGO_LADO_MAX) : 0.0;
        $svg = '';
        $fondoDelLomo = $panel->y + $panel->alto - self::MARGEN;
        if ($logo > 0.0 && $libro->logo !== null) {
            $svg .= $this->imagen($libro->logo, new Rectangulo($centro - $logo / 2, $fondoDelLomo - $logo, $logo, $logo), 'xMidYMid meet');
            $fondoDelLomo -= $logo + self::LOMO_MOTIVO_SEPARACION;
        }
        if ($radio > 0.0) {
            $svg .= Motivo::dibujar($libro->categoria ?? '', $centro, $fondoDelLomo - $radio, $radio, $color);
        }
        if ($insignia > 0.0) {
            $svg .= $this->parrafo([$libro->textos->volumen], $centro, $panel->y + self::MARGEN + $insignia * self::ASCENDENTE, $insignia, 'middle', $color, $this->familia() === 'sans' ? ['font-weight' => 'bold'] : []);
        }
        // El texto deja el mismo espacio arriba que abajo (el mayor de los dos), para seguir centrado.
        $abajo = ($radio > 0.0 ? 2 * $radio + self::LOMO_MOTIVO_SEPARACION : 0.0) + ($logo > 0.0 ? $logo + self::LOMO_MOTIVO_SEPARACION : 0.0);
        $arriba = $insignia > 0.0 ? $insignia + self::LOMO_MOTIVO_SEPARACION : 0.0;

        return [$svg, max($abajo, $arriba), $insignia > 0.0];
    }

    /** El título, el autor y el volumen en una sola línea girada 90°, centrada entre lo que ocupan los adornos. */
    private function textoDelLomo(Libro $libro, Rectangulo $panel, string $color, float $reservado, bool $conInsignia): string
    {
        $largo = $panel->alto - 2 * self::MARGEN - 2 * $reservado;
        // Si el volumen va en la insignia, no se repite en el texto girado.
        $volumen = $conInsignia ? '' : $this->rotuloDeVolumen($libro);
        $completo = implode(' · ', array_filter([$libro->textos->titulo, $libro->textos->autor, $volumen], static fn (string $parte): bool => $parte !== ''));
        $texto = Texto::unaLinea($completo, $largo, min(self::LOMO_TAMANO_MAX, $panel->ancho * self::LOMO_TAMANO_ANCHO), self::LOMO_TAMANO_MIN, $this->medidaDe());

        // El texto va girado 90°. Al girarlo, la línea base queda en x y las letras crecen hacia un lado
        // u otro según el sentido; se corre x para que el texto quede centrado en el lomo.
        $sentido = $libro->lomoDireccion === 'abajo-arriba' ? -1 : 1;
        $x = $panel->x + $panel->ancho / 2 - $sentido * self::LOMO_CENTRADO * $texto['tamano'];
        $y = $panel->y + $panel->alto / 2;

        $this->usar([], $texto['texto']);

        if ($this->textoATrazos) {
            return $this->trazos()->escribir([$texto['texto']], 0.0, 0.0, $texto['tamano'], 'middle', $color, $this->familia(), 'normal', 400, $this->medidaDe(), 0.0, self::INTERLINEADO, 'translate(' . Svg::n($x) . ' ' . Svg::n($y) . ') rotate(' . (90 * $sentido) . ') ');
        }

        return Svg::elemento('text', [
            'transform' => 'translate(' . Svg::n($x) . ' ' . Svg::n($y) . ') rotate(' . (90 * $sentido) . ')',
            'font-family' => Fuentes::pila($this->familia()),
            'font-size' => $texto['tamano'],
            'text-anchor' => 'middle',
            'fill' => $color,
        ], Svg::e($texto['texto']));
    }
}

<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Motivos;

/**
 * Los dibujos de los estilos de época: la ojiva gótica, la voluta barroca, la columna clásica y la mariposa del realismo mágico.
 *
 * Es parte de `Motivo` (se usa desde ella) y se apoya en sus ayudas de dibujo (`lineaPor`, `circuloEn`, `arcoEn`…).
 */
trait MotivosDeEstilos
{
    private function ojiva(): string
    {
        return $this->arcoEn(0.5, 0.1, 1.0, 180, 240) . $this->arcoEn(-0.5, 0.1, 1.0, 300, 360)
            . $this->lineaPor([[-0.5, 0.1], [-0.5, 0.9], [0.5, 0.9], [0.5, 0.1]])
            . $this->arcoEn(0.3, 0.2, 0.6, 180, 240) . $this->arcoEn(-0.3, 0.2, 0.6, 300, 360)
            . $this->lineaPor([[-0.3, 0.2], [-0.3, 0.9]]) . $this->lineaPor([[0.3, 0.2], [0.3, 0.9]]) . $this->circuloEn(0, -0.3, 0.08);
    }

    private function voluta(): string
    {
        return $this->lineaPor(self::espiral(-0.45, 0.1, 0.5, 270, 1.5, -1)) . $this->lineaPor(self::espiral(0.45, 0.1, 0.5, 270, 1.5, 1)) . $this->lineaPor([[-0.45, -0.4], [0.45, -0.4]])
            . $this->circuloEn(-0.3, 0.85, 0.07, true) . $this->circuloEn(0, 0.85, 0.07, true) . $this->circuloEn(0.3, 0.85, 0.07, true);
    }

    private function columna(): string
    {
        $svg = $this->lineaPor([[-0.9, -0.55], [0, -0.95], [0.9, -0.55]], true) . $this->lineaPor([[-0.9, -0.55], [0.9, -0.55], [0.9, -0.4], [-0.9, -0.4]], true)
            . $this->lineaPor([[-0.6, -0.4], [0.6, -0.4], [0.6, -0.25], [-0.6, -0.25]], true) . $this->lineaPor([[-0.7, 0.6], [0.7, 0.6], [0.7, 0.8], [-0.7, 0.8]], true);
        foreach ([-0.5, -0.25, 0.0, 0.25, 0.5] as $x) {
            $svg .= $this->lineaPor([[$x, -0.25], [$x, 0.6]]);
        }

        return $svg;
    }

    private function mariposa(): string
    {
        return $this->elipseEn(0, 0, 0.05, 0.42)
            . $this->hojaEn(-0.42, -0.25, 0.8, 0.55, 25) . $this->hojaEn(0.42, -0.25, 0.8, 0.55, -25)
            . $this->hojaEn(-0.33, 0.35, 0.6, 0.38, -25) . $this->hojaEn(0.33, 0.35, 0.6, 0.38, 25)
            . $this->lineaPor([[0, -0.42], [-0.2, -0.8]]) . $this->lineaPor([[0, -0.42], [0.2, -0.8]]);
    }
}

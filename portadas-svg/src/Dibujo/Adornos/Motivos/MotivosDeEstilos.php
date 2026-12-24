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
            . $this->segmentoEn(-0.3, 0.2, -0.3, 0.9) . $this->segmentoEn(0.3, 0.2, 0.3, 0.9) . $this->circuloEn(0, -0.3, 0.08);
    }

    private function voluta(): string
    {
        return $this->aLosDosLados(fn (int $lado): string => $this->lineaPor(self::espiral($lado * 0.45, 0.1, 0.5, 270, 1.5, $lado))) . $this->segmentoEn(-0.45, -0.4, 0.45, -0.4)
            . $this->circuloEn(-0.3, 0.85, 0.07, true) . $this->circuloEn(0, 0.85, 0.07, true) . $this->circuloEn(0.3, 0.85, 0.07, true);
    }

    private function columna(): string
    {
        $svg = $this->lineaPor([[-0.9, -0.55], [0, -0.95], [0.9, -0.55]], true) . $this->cajaEn(-0.9, -0.55, 0.9, -0.4)
            . $this->cajaEn(-0.6, -0.4, 0.6, -0.25) . $this->cajaEn(-0.7, 0.6, 0.7, 0.8);
        foreach ([-0.5, -0.25, 0.0, 0.25, 0.5] as $x) {
            $svg .= $this->segmentoEn($x, -0.25, $x, 0.6);
        }

        return $svg;
    }

    private function mariposa(): string
    {
        return $this->elipseEn(0, 0, 0.05, 0.42)
            . $this->aLosDosLados(fn (int $lado): string => $this->hojaEn($lado * 0.42, -0.25, 0.8, 0.55, $lado * -25))
            . $this->aLosDosLados(fn (int $lado): string => $this->hojaEn($lado * 0.33, 0.35, 0.6, 0.38, $lado * 25))
            . $this->aLosDosLados(fn (int $lado): string => $this->segmentoEn(0, -0.42, $lado * 0.2, -0.8));
    }
}

<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Motivos;

/**
 * Los dibujos de las escuelas del siglo XIX y las vanguardias: la ciudad, el trigo, las ondas, el faro y las formas.
 *
 * Es parte de `Motivo` (se usa desde ella) y se apoya en sus ayudas de dibujo (`lineaPor`, `circuloEn`, `arcoEn`…).
 */
trait MotivosDeEscuelas
{
    private function ciudad(): string
    {
        return $this->lineaPor([[-1, 0.8], [-1, 0.1], [-0.7, 0.1], [-0.7, -0.3], [-0.35, -0.3], [-0.35, 0.3], [-0.1, 0.3], [-0.1, -0.8], [0.25, -0.8], [0.25, -0.1], [0.5, -0.1], [0.5, 0.2], [1, 0.2], [1, 0.8]], true)
            . $this->segmentoEn(-0.55, -0.1, -0.5, -0.1) . $this->segmentoEn(0.05, -0.55, 0.1, -0.55) . $this->segmentoEn(0.05, -0.3, 0.1, -0.3);
    }

    private function trigo(): string
    {
        $svg = $this->segmentoEn(0, 0.95, 0, -0.55) . $this->hojaEn(0, -0.75, 0.4, 0.18, 90);
        foreach ([-0.45, -0.1, 0.25] as $y) {
            $svg .= $this->aLosDosLados(fn (int $lado): string => $this->hojaEn($lado * 0.22, $y, 0.5, 0.2, $lado * -55));
        }

        return $svg;
    }

    private function ondas(): string
    {
        $svg = '';
        foreach ([-0.5, 0.0, 0.5] as $y) {
            $svg .= $this->lineaPor(self::onda(-1, 2, $y, 0.17, 2));
        }

        return $svg;
    }

    private function faro(): string
    {
        return $this->lineaPor([[-0.28, 0.9], [-0.16, -0.4], [0.16, -0.4], [0.28, 0.9]], true)
            . $this->lineaPor([[-0.2, -0.4], [-0.2, -0.7], [0.2, -0.7], [0.2, -0.4]]) . $this->lineaPor([[-0.26, -0.7], [0, -0.95], [0.26, -0.7]])
            . $this->segmentoEn(0.3, -0.62, 0.95, -0.78) . $this->segmentoEn(0.3, -0.5, 0.95, -0.34)
            . $this->segmentoEn(-0.3, -0.62, -0.95, -0.78) . $this->segmentoEn(-0.3, -0.5, -0.95, -0.34)
            . $this->segmentoEn(-0.6, 0.9, 0.6, 0.9) . $this->segmentoEn(-0.22, 0.1, 0.22, 0.1);
    }

    private function formas(): string
    {
        return $this->circuloEn(-0.2, -0.25, 0.5)
            . $this->cajaEn(-0.85, 0.2, -0.15, 0.9)
            . $this->lineaPor([[0.15, 0.9], [0.9, 0.9], [0.52, 0.0]], true)
            . $this->segmentoEn(0.4, -0.85, 0.9, -0.3);
    }
}

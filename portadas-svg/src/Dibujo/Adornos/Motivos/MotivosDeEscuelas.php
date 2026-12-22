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
            . $this->lineaPor([[-0.55, -0.1], [-0.5, -0.1]]) . $this->lineaPor([[0.05, -0.55], [0.1, -0.55]]) . $this->lineaPor([[0.05, -0.3], [0.1, -0.3]]);
    }

    private function trigo(): string
    {
        $svg = $this->lineaPor([[0, 0.95], [0, -0.55]]) . $this->hojaEn(0, -0.75, 0.4, 0.18, 90);
        foreach ([-0.45, -0.1, 0.25] as $y) {
            $svg .= $this->hojaEn(-0.22, $y, 0.5, 0.2, 55) . $this->hojaEn(0.22, $y, 0.5, 0.2, -55);
        }

        return $svg;
    }

    private function ondas(): string
    {
        $svg = '';
        foreach ([-0.5, 0.0, 0.5] as $y) {
            $onda = [];
            for ($i = 0; $i <= self::SEGMENTOS; $i++) {
                $t = $i / self::SEGMENTOS;
                $onda[] = [-1 + 2 * $t, $y + 0.17 * sin(2 * M_PI * 2 * $t)];
            }
            $svg .= $this->lineaPor($onda);
        }

        return $svg;
    }

    private function faro(): string
    {
        return $this->lineaPor([[-0.28, 0.9], [-0.16, -0.4], [0.16, -0.4], [0.28, 0.9]], true)
            . $this->lineaPor([[-0.2, -0.4], [-0.2, -0.7], [0.2, -0.7], [0.2, -0.4]]) . $this->lineaPor([[-0.26, -0.7], [0, -0.95], [0.26, -0.7]])
            . $this->lineaPor([[0.3, -0.62], [0.95, -0.78]]) . $this->lineaPor([[0.3, -0.5], [0.95, -0.34]])
            . $this->lineaPor([[-0.3, -0.62], [-0.95, -0.78]]) . $this->lineaPor([[-0.3, -0.5], [-0.95, -0.34]])
            . $this->lineaPor([[-0.6, 0.9], [0.6, 0.9]]) . $this->lineaPor([[-0.22, 0.1], [0.22, 0.1]]);
    }

    private function formas(): string
    {
        return $this->circuloEn(-0.2, -0.25, 0.5)
            . $this->lineaPor([[-0.85, 0.2], [-0.15, 0.2], [-0.15, 0.9], [-0.85, 0.9]], true)
            . $this->lineaPor([[0.15, 0.9], [0.9, 0.9], [0.52, 0.0]], true)
            . $this->lineaPor([[0.4, -0.85], [0.9, -0.3]]);
    }
}

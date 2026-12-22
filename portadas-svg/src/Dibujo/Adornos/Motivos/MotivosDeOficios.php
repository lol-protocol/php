<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Motivos;

/**
 * Los dibujos de las ciencias y los oficios: el engranaje, la balanza, la olla, la brújula, el reloj y la lupa.
 *
 * Es parte de `Motivo` (se usa desde ella) y se apoya en sus ayudas de dibujo (`lineaPor`, `circuloEn`, `arcoEn`…).
 */
trait MotivosDeOficios
{
    private function engranaje(): string
    {
        $puntos = [];
        for ($i = 0; $i < 12; $i++) {
            $base = 30 * $i;
            foreach ([[-10, 0.72], [-6, 0.95], [6, 0.95], [10, 0.72]] as [$desvio, $largo]) {
                $rad = deg2rad($base + $desvio);
                $puntos[] = [$largo * cos($rad), $largo * sin($rad)];
            }
        }

        return $this->lineaPor($puntos, true) . $this->circuloEn(0, 0, 0.3);
    }

    private function balanza(): string
    {
        $svg = $this->circuloEn(0, -0.85, 0.08) . $this->lineaPor([[0, -0.77], [0, 0.8]]) . $this->lineaPor([[-0.4, 0.8], [0.4, 0.8]]) . $this->lineaPor([[-0.65, -0.55], [0.65, -0.55]]);
        foreach ([-0.65, 0.65] as $x) {
            $svg .= $this->lineaPor([[$x - 0.3, 0.05], [$x, -0.55], [$x + 0.3, 0.05]]) . $this->arcoEn($x, 0.05, 0.3, 0, 180);
        }

        return $svg;
    }

    private function olla(): string
    {
        $svg = $this->lineaPor([[-0.65, -0.1], [-0.55, 0.75], [0.55, 0.75], [0.65, -0.1]]) . $this->lineaPor([[-0.78, -0.1], [0.78, -0.1]]) . $this->arcoEn(0, -0.1, 0.15, 180, 360)
            . $this->lineaPor([[-0.65, 0.05], [-0.92, 0.05]]) . $this->lineaPor([[0.65, 0.05], [0.92, 0.05]]);
        foreach ([-0.3, 0.0, 0.3] as $x) {
            $vapor = [];
            for ($i = 0; $i <= 24; $i++) {
                $t = $i / 24;
                $vapor[] = [$x + 0.07 * sin(2 * M_PI * 1.5 * $t), -0.3 - 0.6 * $t];
            }
            $svg .= $this->lineaPor($vapor);
        }

        return $svg;
    }

    private function brujula(): string
    {
        $svg = $this->circuloEn(0, 0, 0.9) . $this->lineaPor([[0, -0.7], [0.16, 0], [0, 0.7], [-0.16, 0]], true) . $this->lineaPor([[-0.5, 0], [0, -0.12], [0.5, 0], [0, 0.12]], true);
        for ($i = 0; $i < 12; $i++) {
            $rad = deg2rad(30 * $i);
            $largo = $i % 3 === 0 ? 0.75 : 0.82;
            $svg .= $this->lineaPor([[0.9 * cos($rad), 0.9 * sin($rad)], [$largo * cos($rad), $largo * sin($rad)]]);
        }

        return $svg;
    }

    private function reloj(): string
    {
        return $this->lineaPor([[-0.6, -0.9], [0.6, -0.9]]) . $this->lineaPor([[-0.6, 0.9], [0.6, 0.9]])
            . $this->lineaPor([[-0.5, -0.9], [0.5, -0.9], [0.5, -0.7], [0.06, 0], [0.5, 0.7], [0.5, 0.9], [-0.5, 0.9], [-0.5, 0.7], [-0.06, 0], [-0.5, -0.7]], true)
            . $this->lineaPor([[0, 0], [0, 0.45]]) . $this->lineaPor([[-0.4, 0.9], [0, 0.5], [0.4, 0.9]]) . $this->lineaPor([[-0.3, -0.6], [0.3, -0.6]]);
    }

    private function lupa(): string
    {
        return $this->circuloEn(-0.2, -0.2, 0.6) . $this->lineaPor([[0.23, 0.23], [0.9, 0.9]]) . $this->lineaPor([[0.15, 0.3], [0.3, 0.15]])
            . $this->lineaPor([[-0.45, 0.0], [-0.2, -0.5], [0.05, 0.0]]) . $this->lineaPor([[-0.37, -0.15], [-0.03, -0.15]]);
    }
}

<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Motivos;

/**
 * Los ocho dibujos de lo escrito y lo escenificado: la vela, el sobre, el calendario, la máscara, el castillo, la lira, el periódico y el megáfono.
 *
 * Es parte de `Motivo` (se usa desde ella) y se apoya en sus ayudas de dibujo (`lineaPor`, `circuloEn`, `arcoEn`…).
 */
trait MotivosDePapel
{
    private function vela(): string
    {
        $svg = $this->lineaPor([[-0.2, 0.15], [-0.2, 0.9], [0.2, 0.9], [0.2, 0.15]]) . $this->lineaPor([[0, 0.15], [0, 0.03]]) . $this->hojaEn(0, -0.25, 0.5, 0.28, 90);
        foreach ([-150, -125, -100, -80, -55, -30] as $angulo) {
            $rad = deg2rad($angulo);
            $svg .= $this->lineaPor([[0.42 * cos($rad), -0.25 + 0.42 * sin($rad)], [0.64 * cos($rad), -0.25 + 0.64 * sin($rad)]]);
        }

        return $svg;
    }

    private function sobre(): string
    {
        return $this->lineaPor([[-0.9, -0.55], [0.9, -0.55], [0.9, 0.55], [-0.9, 0.55]], true) . $this->lineaPor([[-0.9, -0.55], [0, 0.15], [0.9, -0.55]])
            . $this->lineaPor([[-0.9, 0.55], [-0.2, -0.05]]) . $this->lineaPor([[0.9, 0.55], [0.2, -0.05]]);
    }

    private function calendario(): string
    {
        $svg = $this->lineaPor([[-0.7, -0.75], [0.7, -0.75], [0.7, 0.85], [-0.7, 0.85]], true) . $this->lineaPor([[-0.7, -0.4], [0.7, -0.4]])
            . $this->lineaPor([[-0.35, -0.95], [-0.35, -0.6]]) . $this->lineaPor([[0.35, -0.95], [0.35, -0.6]]);
        foreach ([-0.4, 0.0, 0.4] as $x) {
            foreach ([-0.1, 0.25, 0.6] as $y) {
                $svg .= $this->circuloEn($x, $y, 0.06, true);
            }
        }

        return $svg;
    }

    private function mascara(): string
    {
        return $this->elipseEn(0, 0, 0.65, 0.85) . $this->hojaEn(-0.28, -0.2, 0.38, 0.16, 15) . $this->hojaEn(0.28, -0.2, 0.38, 0.16, -15)
            . $this->arcoEn(0, 0.1, 0.38, 25, 155) . $this->lineaPor([[0, -0.05], [-0.05, 0.1], [0.05, 0.1]]);
    }

    private function castillo(): string
    {
        $svg = '';
        foreach ([-1, 1] as $lado) {
            $svg .= $this->lineaPor([[$lado * 0.9, 0.85], [$lado * 0.9, -0.1], [$lado * 0.45, -0.1], [$lado * 0.45, 0.85]])
                . $this->lineaPor([[$lado * 0.95, -0.1], [$lado * 0.675, -0.75], [$lado * 0.4, -0.1]], true)
                . $this->lineaPor([[$lado * 0.75, 0.0], [$lado * 0.75, 0.2]]);
        }

        return $svg . $this->lineaPor([[-0.45, 0.85], [-0.45, 0.05], [-0.3, 0.05], [-0.3, 0.2], [-0.15, 0.2], [-0.15, 0.05], [0.15, 0.05], [0.15, 0.2], [0.3, 0.2], [0.3, 0.05], [0.45, 0.05], [0.45, 0.85]])
            . $this->lineaPor([[-0.15, 0.85], [-0.15, 0.6]]) . $this->arcoEn(0, 0.6, 0.15, 180, 360) . $this->lineaPor([[0.15, 0.6], [0.15, 0.85]]) . $this->lineaPor([[-0.95, 0.85], [0.95, 0.85]]);
    }

    private function lira(): string
    {
        $brazo = [[-0.6, -0.85], [-0.8, -0.4], [-0.7, 0.15], [-0.35, 0.55], [0, 0.65]];
        $espejo = array_map(static fn (array $p): array => [-$p[0], $p[1]], array_reverse($brazo));
        $svg = $this->lineaPor([...$brazo, ...array_slice($espejo, 1)]) . $this->lineaPor([[-0.7, -0.85], [0.7, -0.85]]) . $this->lineaPor([[-0.3, 0.9], [0.3, 0.9]]) . $this->lineaPor([[0, 0.65], [0, 0.9]]);
        foreach ([-0.3, -0.1, 0.1, 0.3] as $x) {
            $svg .= $this->lineaPor([[$x, -0.85], [$x, 0.5]]);
        }

        return $svg;
    }

    private function periodico(): string
    {
        $svg = $this->lineaPor([[-0.85, -0.8], [0.85, -0.8], [0.85, 0.8], [-0.85, 0.8]], true) . $this->lineaPor([[-0.7, -0.65], [0.7, -0.65], [0.7, -0.35], [-0.7, -0.35]], true)
            . $this->lineaPor([[0.05, -0.2], [0.7, -0.2], [0.7, 0.3], [0.05, 0.3]], true);
        foreach ([-0.15, 0.05, 0.25, 0.45, 0.65] as $y) {
            $svg .= $this->lineaPor([[-0.7, $y], [-0.1, $y]]);
        }

        return $svg . $this->lineaPor([[0.05, 0.5], [0.7, 0.5]]) . $this->lineaPor([[0.05, 0.65], [0.7, 0.65]]);
    }

    private function megafono(): string
    {
        return $this->lineaPor([[-0.8, -0.2], [0.3, -0.65], [0.3, 0.65], [-0.8, 0.2]], true) . $this->elipseEn(0.3, 0, 0.1, 0.65)
            . $this->lineaPor([[-0.5, 0.14], [-0.55, 0.8], [-0.3, 0.8], [-0.25, 0.28]])
            . $this->arcoEn(0.2, 0, 0.55, -35, 35) . $this->arcoEn(0.2, 0, 0.78, -35, 35);
    }
}

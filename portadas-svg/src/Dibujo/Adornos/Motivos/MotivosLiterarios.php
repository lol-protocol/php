<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Motivos;

/**
 * Los once dibujos de los movimientos literarios: del amanecer del romanticismo a la mariposa del realismo mágico.
 *
 * Es parte de `Motivo` (se usa desde ella) y se apoya en sus ayudas de dibujo (`lineaPor`, `circuloEn`, `arcoEn`…).
 */
trait MotivosLiterarios
{
    private function amanecer(): string
    {
        $svg = $this->lineaPor([[-1, 0.55], [1, 0.55]]) . $this->arcoEn(0, 0.55, 0.5, 180, 360);
        foreach ([195, 232, 270, 308, 345] as $angulo) {
            $rad = deg2rad($angulo);
            $svg .= $this->lineaPor([[0.68 * cos($rad), 0.55 + 0.68 * sin($rad)], [0.95 * cos($rad), 0.55 + 0.95 * sin($rad)]]);
        }

        return $svg . $this->lineaPor([[-0.6, 0.85], [0.6, 0.85]]);
    }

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

    private function luna(): string
    {
        // Media luna: el contorno del círculo grande que queda fuera del pequeño, y el del pequeño que queda
        // dentro del grande.
        [$x1, $y1, $r1, $x2, $y2, $r2] = [-0.1, 0.0, 0.8, 0.3, -0.1, 0.62];
        $n = 2 * self::SEGMENTOS;
        /** @var list<array{array{float, float}, bool}> $fuera */
        $fuera = [];
        /** @var list<array{array{float, float}, bool}> $dentro */
        $dentro = [];
        for ($i = 0; $i < $n; $i++) {
            $rad = 2 * M_PI * $i / $n;
            $grande = [$x1 + $r1 * cos($rad), $y1 + $r1 * sin($rad)];
            $pequeno = [$x2 + $r2 * cos($rad), $y2 + $r2 * sin($rad)];
            $fuera[] = [$grande, hypot($grande[0] - $x2, $grande[1] - $y2) >= $r2];
            $dentro[] = [$pequeno, hypot($pequeno[0] - $x1, $pequeno[1] - $y1) <= $r1];
        }
        return $this->lineaPor([...self::tramo($fuera), ...array_reverse(self::tramo($dentro))], true)
            . $this->lineaPor(self::estrella(0.62, -0.6, 0.2, 0.05), true);
    }

    /**
     * El tramo seguido de puntos marcados `true`, empezando justo después del hueco para que salga seguido
     * aunque cruce los 0°.
     *
     * @param list<array{array{float, float}, bool}> $puntos
     * @return list<array{float, float}>
     */
    private static function tramo(array $puntos): array
    {
        $n = count($puntos);
        $inicio = 0;
        for ($i = 0; $i < $n; $i++) {
            if (!$puntos[($i + $n - 1) % $n][1] && $puntos[$i][1]) {
                $inicio = $i;
                break;
            }
        }
        $seguido = [];
        for ($k = 0; $k < $n && $puntos[($inicio + $k) % $n][1]; $k++) {
            $seguido[] = $puntos[($inicio + $k) % $n][0];
        }

        return $seguido;
    }

    private function mariposa(): string
    {
        return $this->elipseEn(0, 0, 0.05, 0.42)
            . $this->hojaEn(-0.42, -0.25, 0.8, 0.55, 25) . $this->hojaEn(0.42, -0.25, 0.8, 0.55, -25)
            . $this->hojaEn(-0.33, 0.35, 0.6, 0.38, -25) . $this->hojaEn(0.33, 0.35, 0.6, 0.38, 25)
            . $this->lineaPor([[0, -0.42], [-0.2, -0.8]]) . $this->lineaPor([[0, -0.42], [0.2, -0.8]]);
    }

    /**
     * Estrella de cuatro puntas (largo `$punta`, cintura `$cintura`) centrada en (x, y), en el cuadrado de -1 a 1.
     *
     * @return list<array{float, float}>
     */
    private static function estrella(float $x, float $y, float $punta, float $cintura): array
    {
        $puntos = [];
        for ($i = 0; $i < 8; $i++) {
            $rad = deg2rad(45 * $i - 90);
            $largo = $i % 2 === 0 ? $punta : $cintura;
            $puntos[] = [$x + $largo * cos($rad), $y + $largo * sin($rad)];
        }

        return $puntos;
    }
}

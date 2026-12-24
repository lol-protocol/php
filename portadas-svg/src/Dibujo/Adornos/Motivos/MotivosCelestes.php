<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos\Motivos;

/**
 * Los dibujos que miran al cielo: el amanecer del romanticismo, la luna simbolista (con su estrella), el átomo y la esfera.
 *
 * Es parte de `Motivo` (se usa desde ella) y se apoya en sus ayudas de dibujo (`lineaPor`, `circuloEn`, `arcoEn`…).
 */
trait MotivosCelestes
{
    private function amanecer(): string
    {
        $svg = $this->segmentoEn(-1, 0.55, 1, 0.55) . $this->arcoEn(0, 0.55, 0.5, 180, 360);
        foreach ([195, 232, 270, 308, 345] as $angulo) {
            $svg .= $this->rayoEn(0, 0.55, 0.68, 0.95, $angulo);
        }

        return $svg . $this->segmentoEn(-0.6, 0.85, 0.6, 0.85);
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
            . $this->lineaPor(self::estrella(0.62, -0.6, 0.2, 0.05, 4, -90), true);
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

    private function atomo(): string
    {
        return implode('', array_map(fn (int $giro): string => $this->elipseEn(0, 0, 0.95, 0.35, $giro), [0, 60, 120])) . $this->circuloEn(0, 0, 0.12, true);
    }

    private function esfera(): string
    {
        return $this->circuloEn(0, 0, 0.85) . $this->elipseEn(0, 0, 0.85, 0.28, 0) . $this->elipseEn(0, 0, 0.3, 0.85, 0) . $this->elipseEn(0, 0, 0.85, 0.28, 35)
            . $this->segmentoEn(0, -0.97, 0, 0.97) . $this->circuloEn(0, 0, 0.1, true);
    }
}

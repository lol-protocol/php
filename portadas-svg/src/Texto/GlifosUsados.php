<?php

declare(strict_types=1);

namespace PortadasSvg\Texto;

use PortadasSvg\Dibujo\Svg;

/** Los contornos que usa una pieza, definidos una sola vez en `<defs>` y referidos con `<use>`. */
final class GlifosUsados
{
    /** @var array<string, string> contornos por identificador */
    private array $contornos = [];

    public function reiniciar(): void
    {
        $this->contornos = [];
    }

    /** Un `<use>` del contorno con ese identificador, que se anota para `defs()`. */
    public function usar(string $id, string $contorno, float $x, float $y = 0.0): string
    {
        $this->contornos[$id] = $contorno;

        return Svg::elemento('use', ['xlink:href' => "#$id", 'x' => $x] + ($y === 0.0 ? [] : ['y' => $y]));
    }

    /** Los contornos que usan las letras de la pieza, una sola vez cada uno. */
    public function defs(): string
    {
        if ($this->contornos === []) {
            return '';
        }
        ksort($this->contornos);
        $trazados = '';
        foreach ($this->contornos as $id => $contorno) {
            $trazados .= Svg::elemento('path', ['id' => $id, 'd' => $contorno]);
        }

        return "<defs>\n" . $trazados . "</defs>\n";
    }
}

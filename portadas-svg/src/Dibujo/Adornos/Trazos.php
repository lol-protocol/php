<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Adornos;

/** Lo que comparten los adornos y los motivos: los puntos de las curvas y de las siluetas, que luego traza una `Pluma`. */
abstract class Trazos
{
    use Curvas, Siluetas;

    /** Segmentos con los que se aproxima una circunferencia o una curva: a ese tamaño no se nota la diferencia. */
    protected const SEGMENTOS = 48;

    /**
     * Lo que `$dibujo` pinta en cada una de las `$cuantos` direcciones repartidas por igual alrededor de un centro.
     *
     * @param callable(float): string $dibujo recibe los grados de su dirección (0° a la derecha, y crecen hacia abajo)
     */
    protected static function alrededor(int $cuantos, callable $dibujo): string
    {
        $svg = '';
        for ($i = 0; $i < $cuantos; $i++) {
            $svg .= $dibujo(360 * $i / $cuantos);
        }

        return $svg;
    }
}

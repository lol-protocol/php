<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/** Las franjas negras de un código de barras, a partir de sus módulos. */
final class FranjasDeBarras
{
    /**
     * Las franjas negras de unos módulos, como [primer módulo, cuántos]. Las franjas de las guardas (inicio, centro y
     * final) se marcan aparte en `esGuarda`, porque se dibujan más largas.
     *
     * @return list<array{int, int}>
     */
    public static function franjas(string $modulos): array
    {
        $franjas = [];
        $inicio = null;
        foreach (str_split($modulos . '0') as $posicion => $modulo) {
            if ($modulo === '1' && $inicio === null) {
                $inicio = $posicion;
            } elseif ($modulo === '0' && $inicio !== null) {
                $franjas[] = [$inicio, $posicion - $inicio];
                $inicio = null;
            }
        }

        return $franjas;
    }

    /** Si el módulo en esa posición (0 a 94) es de una guarda: la de inicio, la central o la final. */
    public static function esGuarda(int $posicion): bool
    {
        return $posicion < 3 || ($posicion >= 45 && $posicion < 50) || $posicion >= 92;
    }
}

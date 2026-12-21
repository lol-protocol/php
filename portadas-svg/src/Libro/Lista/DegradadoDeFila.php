<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lista;

use PortadasSvg\Apoyo\Numeros;

/** El objeto `degradado` de un libro, a partir de las columnas de su fila. */
final class DegradadoDeFila
{
    /**
     * El objeto `degradado` de un libro a partir de sus tres columnas: `degradado` es «auto» o de 2 a 6
     * colores separados por espacios.
     *
     * @param array<string, string> $celdas
     * @return array<string, mixed>
     */
    public static function de(array $celdas): array
    {
        $degradado = [];
        if (isset($celdas['degradado_tipo'])) {
            $degradado['tipo'] = mb_strtolower($celdas['degradado_tipo']);
        }
        if (isset($celdas['degradado_angulo'])) {
            $degradado['angulo'] = Numeros::decimal($celdas['degradado_angulo'], true)
                ?? throw new \InvalidArgumentException("'degradado_angulo' debe ser un número de grados, no «{$celdas['degradado_angulo']}».");
        }
        $colores = $celdas['degradado'] ?? 'auto';
        if (mb_strtolower($colores) !== 'auto') {
            $degradado['colores'] = preg_split('/\s+/', $colores, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        return $degradado;
    }
}

<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lista;

/** Los grupos de columnas de una fila de lista (colores, formato y degradado) vueltos campos del libro. */
final class GruposDeFila
{
    /**
     * Suma a los datos sueltos los grupos (colores, formato y degradado) que la fila trajo.
     *
     * @param array<string, mixed> $datos
     * @param array<string, string> $colores
     * @param array<string, float> $formato
     * @param array<string, string> $degradado
     * @return array<string, mixed>
     */
    public static function unir(array $datos, array $colores, array $formato, array $degradado): array
    {
        if ($colores !== []) {
            $datos['colores'] = $colores;
        }
        if ($formato !== []) {
            if (isset($datos['formato'])) {
                throw new \InvalidArgumentException("usa 'formato' (un nombre) o 'ancho_mm' y 'alto_mm', no los dos.");
            }
            $datos['formato'] = $formato;
        }
        if ($degradado !== []) {
            $datos['degradado'] = DegradadoDeFila::de($degradado);
        }

        return $datos;
    }
}

<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/** Lee y comprueba el objeto `degradado` de un libro. */
final class LectorDeDegradado
{
    /** Cuánto se aleja el segundo color de «auto» del color del texto. */
    private const DESPLAZAMIENTO_AUTO = 0.4;

    /**
     * `tipo` es lineal (por defecto) o radial; `angulo` va en grados, 0 de izquierda a derecha y 90 de arriba abajo;
     * `colores` es una lista de 2 a 6 colores o «auto». Con «auto», el segundo color se aleja del color de texto, así que
     * el contraste mejora de un extremo al otro.
     *
     * @param array<string, mixed> $datos
     * @return array{string, float, list<string>} tipo, ángulo y colores
     */
    public static function leer(array $datos, string $fondo, string $texto): array
    {
        $tipo = $datos['tipo'] ?? 'lineal';
        if (!in_array($tipo, ['lineal', 'radial'], true)) {
            throw new \InvalidArgumentException("degradado.tipo debe ser lineal o radial.");
        }

        $angulo = $datos['angulo'] ?? 90;
        if (!is_int($angulo) && !is_float($angulo)) {
            throw new \InvalidArgumentException("degradado.angulo debe ser un número de grados.");
        }

        $colores = $datos['colores'] ?? 'auto';
        if ($colores === 'auto') {
            $hacia = Color::esClaro($texto) ? Color::NEGRO : Color::BLANCO;
            $colores = [$fondo, Color::mezclar($fondo, $hacia, self::DESPLAZAMIENTO_AUTO)];
        } elseif (!is_array($colores) || count($colores) < 2 || count($colores) > 6) {
            throw new \InvalidArgumentException('degradado.colores debe ser «auto» o una lista de 2 a 6 colores.');
        }
        $lista = [];
        foreach ($colores as $color) {
            if (!is_string($color) || !Color::valido($color)) {
                throw new \InvalidArgumentException('degradado.colores: cada color debe ser #rrggbb.');
            }
            $lista[] = $color;
        }

        return [$tipo, (float) $angulo, $lista];
    }
}

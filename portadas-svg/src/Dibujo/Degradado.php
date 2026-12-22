<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo;

/**
 * Degradado de color para el fondo de la cubierta, en SVG.
 *
 * Las coordenadas van en milímetros sobre el lienzo entero (userSpaceOnUse). Así el degradado es
 * continuo entre piezas, y cada recorte muestra el mismo tramo que la cubierta completa.
 */
final class Degradado
{
    /** Identificador del degradado dentro del SVG. */
    public const ID = 'fondo-degradado';

    /** @param list<string> $colores */
    private function __construct(
        public readonly string $tipo,
        public readonly float $angulo,
        public readonly array $colores,
    ) {
    }

    /**
     * Lee el objeto `degradado` del JSON (ver `LectorDeDegradado`).
     *
     * @param array<string, mixed> $datos
     */
    public static function desdeArray(array $datos, string $fondo, string $texto): self
    {
        [$tipo, $angulo, $colores] = LectorDeDegradado::leer($datos, $fondo, $texto);

        return new self($tipo, $angulo, $colores);
    }

    /** Elemento `<defs>` con el degradado, para el lienzo dado. */
    public function defs(Rectangulo $lienzo): string
    {
        $paradas = '';
        $ultima = count($this->colores) - 1;
        foreach ($this->colores as $indice => $color) {
            $paradas .= Svg::elemento('stop', ['offset' => $indice / $ultima, 'stop-color' => $color]);
        }

        return '<defs>' . "\n" . $this->gradiente($lienzo, $paradas) . '</defs>' . "\n";
    }

    public function descripcion(): string
    {
        $forma = $this->tipo === 'radial' ? 'radial desde el centro' : 'lineal, ' . Svg::n($this->angulo) . '°';

        return "degradado $forma: " . implode(' → ', $this->colores);
    }

    private function gradiente(Rectangulo $lienzo, string $paradas): string
    {
        $cx = $lienzo->x + $lienzo->ancho / 2;
        $cy = $lienzo->y + $lienzo->alto / 2;

        if ($this->tipo === 'radial') {
            // El radio llega a la esquina: el último color queda justo en los vértices.
            $radio = sqrt($lienzo->ancho ** 2 + $lienzo->alto ** 2) / 2;

            return Svg::elemento('radialGradient', [
                'id' => self::ID,
                'gradientUnits' => 'userSpaceOnUse',
                'cx' => $cx,
                'cy' => $cy,
                'r' => $radio,
            ], $paradas);
        }

        // La recta del degradado pasa por el centro y su largo cubre las cuatro esquinas.
        $radianes = deg2rad($this->angulo);
        $ux = cos($radianes);
        $uy = sin($radianes);
        $mitad = (abs($lienzo->ancho * $ux) + abs($lienzo->alto * $uy)) / 2;

        return Svg::elemento('linearGradient', [
            'id' => self::ID,
            'gradientUnits' => 'userSpaceOnUse',
            'x1' => $cx - $ux * $mitad,
            'y1' => $cy - $uy * $mitad,
            'x2' => $cx + $ux * $mitad,
            'y2' => $cy + $uy * $mitad,
        ], $paradas);
    }
}

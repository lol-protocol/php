<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Esquema;

use PortadasSvg\Libro\Lectura\LectorDeColores;

/** Las propiedades de color del esquema del libro: tema, colores y degradado. */
final class EsquemaDeColores
{
    private const COLOR = '^#[0-9a-fA-F]{6}$';

    /** @return array<string, array<string, mixed>> */
    public static function propiedades(): array
    {
        $color = ['type' => 'string', 'pattern' => self::COLOR];

        return [
            'tema' => ['enum' => LectorDeColores::TEMAS, 'description' => 'Vacío es no pedir ninguno.'],
            'colores' => ['type' => 'object', 'additionalProperties' => false, 'properties' => ['fondo' => $color, 'texto' => $color, 'acento' => $color]],
            'degradado' => ['type' => 'object', 'additionalProperties' => false, 'properties' => [
                'tipo' => ['enum' => ['lineal', 'radial'], 'default' => 'lineal'],
                'angulo' => ['type' => 'number', 'default' => 90],
                'colores' => ['oneOf' => [['const' => 'auto'], ['type' => 'array', 'minItems' => 2, 'maxItems' => 6, 'items' => $color]], 'default' => 'auto'],
            ]],
        ];
    }
}

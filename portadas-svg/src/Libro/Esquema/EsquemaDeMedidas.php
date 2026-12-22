<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Esquema;

use PortadasSvg\Libro\EsquemaJson;
use PortadasSvg\Libro\Lectura\LectorDeFormato as Formatos;
use PortadasSvg\Libro\Libro;

/** Las propiedades de medidas del esquema del libro: formato, sangrado, solapas, lomo y opacidad. */
final class EsquemaDeMedidas
{
    /** @return array<string, array<string, mixed>> */
    public static function propiedades(): array
    {
        $mm = static fn (float $minimo, float $maximo): array => ['type' => 'number', 'minimum' => $minimo, 'maximum' => $maximo];

        return [
            'paginas' => ['type' => 'number', 'minimum' => 2, 'description' => 'Con el grosor de la hoja da el ancho del lomo.'],
            'formato' => ['oneOf' => [
                ['type' => 'string', 'pattern' => EsquemaJson::sinDistinguirMayusculas(array_keys(Formatos::FORMATOS)), 'description' => 'Un formato con nombre: ' . implode(', ', array_keys(Formatos::FORMATOS)) . ' (sin distinguir mayúsculas).'],
                ['type' => 'object', 'additionalProperties' => false, 'properties' => ['ancho_mm' => $mm(Formatos::LADO_MINIMO, Formatos::LADO_MAXIMO) + ['default' => 135], 'alto_mm' => $mm(Formatos::LADO_MINIMO, Formatos::LADO_MAXIMO) + ['default' => 210]]],
            ]],
            'sangrado_mm' => $mm(0, Formatos::SANGRADO_MAXIMO) + ['default' => 3],
            'solapas_mm' => ['oneOf' => [['const' => 0], ['type' => 'number', 'minimum' => Formatos::SOLAPA_MINIMA]], 'default' => 0],
            'lomo_mm' => $mm(0, Formatos::LOMO_MAXIMO) + ['description' => 'Si se da, manda sobre `paginas` y `grosor_hoja_mm`.'],
            'grosor_hoja_mm' => $mm(Formatos::GROSOR_MINIMO, Formatos::GROSOR_MAXIMO) + ['default' => 0.1],
            'lomo_direccion' => ['enum' => Libro::LOMO_DIRECCIONES, 'default' => 'arriba-abajo'],
            'imagen_opacidad' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1, 'default' => Libro::IMAGEN_OPACIDAD],
        ];
    }
}

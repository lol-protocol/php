<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lectura;

use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Campos;

/**
 * Los colores de un libro: los de su categoría (con el tema pedido), los de su plantilla, o los de un tono neutro si se pidió un tema sin categoría; y lo que el libro da en `colores`, que manda sobre todo eso.
 */
final class LectorDeColores
{
    /** Los temas de color que se pueden pedir (vacío es no pedir ninguno). */
    private const TEMAS = ['', 'claro', 'oscuro'];
    /** Tono (en grados) de la paleta de un tema pedido sin categoría: el crema de la plantilla clásica. */
    private const TONO_NEUTRO = 41.0;

    /**
     * Los colores del libro: sin colores propios, los de la categoría (con el tema pedido); sin categoría, los de la
     * plantilla, o los de un tono neutro si se pidió un tema. Lo que el libro da en `colores` manda sobre todo eso.
     *
     * @param array{slug: string, nombre: string, familia: string, tono: int}|null $categoria
     * @return array{fondo: string, texto: string, acento: string}
     */
    public static function leer(Campos $campos, string $plantilla, ?array $categoria): array
    {
        $tema = LectorDeTextos::texto($campos, 'tema');
        if (!in_array($tema, self::TEMAS, true)) {
            throw $campos->error("'tema' debe ser claro u oscuro, no «{$tema}».");
        }
        $objeto = $campos->conId(static fn (): Plantilla => Plantilla::crear($plantilla));
        $colores = match (true) {
            $categoria !== null => $objeto->paletaConTema($categoria['tono'], $tema === '' ? null : $tema),
            $tema !== '' => $objeto->paletaConTema(self::TONO_NEUTRO, $tema),
            default => $objeto->coloresPorDefecto(),
        };
        foreach ($campos->objeto('colores') as $rol => $color) {
            if (!array_key_exists($rol, $colores)) {
                throw $campos->error("el color '$rol' no existe; usa fondo, texto o acento.");
            }
            if (!is_string($color) || !Color::valido($color)) {
                throw $campos->error("el color '$rol' debe ser #rrggbb.");
            }
            $colores[$rol] = $color;
        }

        return $colores;
    }
}

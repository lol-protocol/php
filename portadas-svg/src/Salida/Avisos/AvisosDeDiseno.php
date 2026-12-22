<?php

declare(strict_types=1);

namespace PortadasSvg\Salida\Avisos;

use PortadasSvg\Apoyo\Numeros;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Salida\Avisos;

/** Avisos del diseño de un libro: un lomo muy estrecho y el contraste del texto con el fondo. */
final class AvisosDeDiseno
{
    /** @return list<string> */
    public static function lomoEstrecho(Libro $libro): array
    {
        if ($libro->formato->lomo >= Plantilla::LOMO_MINIMO) {
            return [];
        }

        return ['El lomo mide ' . Numeros::mm($libro->formato->lomo) . ' mm y con menos de ' . Numeros::mm(Plantilla::LOMO_MINIMO) . ' mm no se escribe su texto: da más páginas, un papel más grueso o un `lomo_mm` propio.'];
    }

    /**
     * El color del texto contra el fondo y contra cada color del degradado. Avisa una sola vez, con el primer fondo que
     * no llega al contraste mínimo.
     *
     * @return list<string>
     */
    public static function contrasteConElFondo(Libro $libro): array
    {
        $texto = $libro->colores['texto'];
        foreach ([$libro->colores['fondo'], ...($libro->degradado === null ? [] : $libro->degradado->colores)] as $fondo) {
            $contraste = Color::contraste($texto, $fondo);
            if ($contraste < Avisos::CONTRASTE_MINIMO) {
                return ["El texto ($texto) casi no se lee sobre el fondo $fondo (contraste " . number_format($contraste, 1, ',', '') . ':1, mínimo 4,5:1).'];
            }
        }

        return [];
    }
}

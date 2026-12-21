<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lectura;

use PortadasSvg\Apoyo\Nombres;
use PortadasSvg\Libro\Campos;
use PortadasSvg\Libro\Formato;
use PortadasSvg\Libro\Libro;

/**
 * El formato de un libro: las medidas de corte (por nombre o por `ancho_mm` y `alto_mm`), el sangrado, las solapas y el lomo (de `lomo_mm` o de las páginas y el grosor de la hoja).
 */
final class LectorDeFormato
{
    /**
     * Límites de las medidas, en mm. Pasarse de ahí casi seguro es un error de unidades (centímetros o
     * pulgadas en vez de milímetros), y es mejor avisar antes de dibujar un lomo de cinco metros.
     */
    public const LADO_MINIMO = 50.0;
    public const LADO_MAXIMO = 500.0;
    public const SANGRADO_MAXIMO = 10.0;
    public const SOLAPA_MINIMA = 40.0;
    public const LOMO_MAXIMO = 150.0;
    /** Grosor de una hoja de papel, en mm. */
    public const GROSOR_MINIMO = 0.02;
    public const GROSOR_MAXIMO = 0.5;
    /** Formatos con nombre (ancho × alto de corte, en mm) para no escribir las medidas. */
    public const FORMATOS = ['novela' => [135.0, 210.0], 'bolsillo' => [110.0, 178.0], 'a5' => [148.0, 210.0], 'a6' => [105.0, 148.0], 'ebook' => [100.0, 160.0]];

    /** Las medidas de corte, el sangrado, las solapas y el lomo (de `lomo_mm` o de las páginas y el grosor de la hoja). */
    public static function leer(Campos $campos): Formato
    {
        $corte = self::medidasDeCorte($campos);
        $ancho = $corte->numero('ancho_mm', 135.0, self::LADO_MINIMO, self::LADO_MAXIMO);
        $alto = $corte->numero('alto_mm', 210.0, self::LADO_MINIMO, self::LADO_MAXIMO);
        $solapas = $campos->numero('solapas_mm', 0.0, 0.0);
        if ($solapas > 0.0 && $solapas < self::SOLAPA_MINIMA) {
            throw $campos->error("'solapas_mm' debe ser 0 (sin solapas) o " . self::SOLAPA_MINIMA . ' o más.');
        }
        if ($solapas > $ancho) {
            throw $campos->error("'solapas_mm' ($solapas mm) no puede ser mayor que el ancho de la portada ($ancho mm).");
        }

        return new Formato(ancho: $ancho, alto: $alto, sangrado: $campos->numero('sangrado_mm', 3.0, 0.0, self::SANGRADO_MAXIMO), solapas: $solapas, lomo: self::lomo($campos));
    }

    /** `formato` es un nombre (`bolsillo`) o un objeto con `ancho_mm` y `alto_mm`; aquí siempre sale como objeto. */
    private static function medidasDeCorte(Campos $campos): Campos
    {
        if (!is_string($campos->crudo('formato'))) {
            return $campos->dentroDe('formato');
        }
        $nombre = LectorDeTextos::texto($campos, 'formato');
        $medida = self::FORMATOS[Nombres::plegar($nombre)] ?? throw $campos->error("el formato «{$nombre}» no existe; usa " . implode(', ', array_keys(self::FORMATOS)) . ' o ancho_mm y alto_mm.');

        return new Campos($campos->id, ['ancho_mm' => $medida[0], 'alto_mm' => $medida[1]]);
    }

    private static function lomo(Campos $campos): float
    {
        if ($campos->tiene('lomo_mm')) {
            return $campos->numero('lomo_mm', null, 0.0, self::LOMO_MAXIMO);
        }
        $grosor = $campos->numero('grosor_hoja_mm', 0.1, self::GROSOR_MINIMO, self::GROSOR_MAXIMO);
        $lomo = ceil($campos->numero('paginas', null, 2.0) / 2) * $grosor;
        if ($lomo > self::LOMO_MAXIMO) {
            throw $campos->error("con esas 'paginas' y ese 'grosor_hoja_mm' el lomo sale de " . round($lomo, 1) . ' mm, y el máximo es ' . self::LOMO_MAXIMO . " mm. Revisa los dos campos o da 'lomo_mm'.");
        }

        return $lomo;
    }

    /** El sentido en que se gira el texto del lomo (ver `Libro::LOMO_DIRECCIONES`); `arriba-abajo` si no se da. */
    public static function lomoDireccion(Campos $campos): string
    {
        $direccion = LectorDeTextos::texto($campos, 'lomo_direccion', 'arriba-abajo');
        if (!in_array($direccion, Libro::LOMO_DIRECCIONES, true)) {
            throw $campos->error("'lomo_direccion' debe ser " . implode(' o ', Libro::LOMO_DIRECCIONES) . '.');
        }

        return $direccion;
    }
}

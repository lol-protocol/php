<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Libro\Libro;

/** Las piezas que se escriben de un libro y lo que dice cada una de sí misma. */
final class Piezas
{
    /**
     * Archivo => [vista, nombre legible]. Cada libro lleva cuatro SVG: portada, contratapa, lomo y la
     * cubierta, que es el sobrelomo si tiene solapas y la cubierta completa si no.
     */
    public const TODAS = [
        'portada.svg' => ['portada', 'Portada'],
        'contratapa.svg' => ['contratapa', 'Contratapa'],
        'lomo.svg' => ['lomo', 'Lomo'],
        'cubierta-completa.svg' => ['cubierta', 'Cubierta completa'],
        'sobrelomo.svg' => ['sobrelomo', 'Sobrelomo'],
    ];

    /**
     * El sobrelomo ya incluye la cubierta completa y sus solapas, así que con solapas no se escribe la
     * cubierta completa, y sin solapas no hay sobrelomo.
     *
     * @return array<string, array{0: string, 1: string}> archivo => [vista, nombre legible]
     */
    public static function de(Libro $libro): array
    {
        $excluida = $libro->formato->solapas > 0 ? 'cubierta-completa.svg' : 'sobrelomo.svg';

        return array_diff_key(self::TODAS, [$excluida => true]);
    }

    /**
     * Lo que dice una pieza, para quien no la ve: qué pieza es, de qué libro y, en la contratapa, su texto.
     * Se recorta a 500 letras.
     */
    public static function descripcion(Libro $libro, string $vista, string $nombre): string
    {
        $textos = $libro->textos;
        $libroDe = '«' . $textos->titulo . '»' . ($textos->subtitulo === '' ? '' : ": {$textos->subtitulo}") . ', de ' . $textos->autor . '.';
        $texto = match ($vista) {
            'contratapa', 'cubierta', 'sobrelomo' => ($textos->cita === '' ? '' : "«{$textos->cita}» ") . $textos->contratapa,
            default => '',
        };
        $texto = trim((string) preg_replace('/\s+/u', ' ', $texto));
        if (mb_strlen($texto) > 500) {
            $texto = rtrim(mb_substr($texto, 0, 499)) . '…';
        }

        return trim("$nombre del libro $libroDe $texto");
    }
}

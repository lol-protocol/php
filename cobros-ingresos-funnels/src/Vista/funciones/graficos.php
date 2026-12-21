<?php

declare(strict_types=1);

// Los helpers de las vistas para los graficos de barras.

/** Altura porcentual para una barra, con un piso visible cuando el valor es > 0. */
function altura_en_pct(float $valor, float $max): float
{
    if ($max <= 0 || $valor <= 0) {
        return 0.0;
    }
    return max(2.0, round($valor / $max * 100, 1));
}

/**
 * Mini-grafico de barra individual en SVG (vertical u horizontal segun el
 * $estilo que se le pase: 'height:NN%' o 'width:NN%'). No lleva viewBox a
 * proposito: sin el, las coordenadas del rect son px reales del layout CSS
 * que la contiene (igual que un div con border-radius), asi que el tamano
 * lo sigue resolviendo el flexbox existente sin distorsion.
 */
function barra_svg(string $clase, string $estilo, string $color, string $tooltip, int $radio = 4): string
{
    $tituloEsc = e($tooltip);
    return '<svg class="' . e($clase) . '" style="' . e($estilo) . '"'
        . ' role="img" aria-label="' . $tituloEsc . '" tabindex="0">'
        . '<rect width="100%" height="100%" rx="' . $radio . '" ry="' . $radio . '" fill="' . e($color) . '"></rect>'
        . '<title>' . $tituloEsc . '</title>'
        . '</svg>';
}

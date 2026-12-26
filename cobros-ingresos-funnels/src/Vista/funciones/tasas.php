<?php

declare(strict_types=1);

// Los helpers de las vistas para mostrar tasas de cambio. Se cargan con composer (autoload files).

/**
 * La tasa de cambio de una moneda como la guarda la base (cuantos dolares vale una unidad), sin los
 * ceros que sobran: "0.00100000" -> "0.001", "1.09000000" -> "1.09", "100.00000000" -> "100".
 */
function tasa_en_usd(string $tasa): string
{
    return str_contains($tasa, '.') ? rtrim(rtrim($tasa, '0'), '.') : $tasa;
}

/**
 * Cuantas unidades de la moneda valen un dolar, que es como se dice una cotizacion ("1 USD = 952.38 CLP"):
 * la inversa de la tasa. Con dos decimales desde 100 unidades (CLP, JPY) y con cuatro por debajo (EUR, KWD),
 * donde dos decimales esconderian el cambio. '' si la tasa no es positiva.
 */
function unidades_por_usd(string $tasa): string
{
    $valor = (float) $tasa;
    if ($valor <= 0.0) {
        return '';
    }
    $unidades = 1 / $valor;

    return number_format($unidades, $unidades >= 100 ? 2 : 4);
}

/** El cambio de una tasa frente a la anterior, con signo y dos decimales ('+1.25%'), o '—' si no hay con que comparar. */
function cambio_de_tasa(string $tasa, ?string $anterior): string
{
    $cambio = $anterior === null ? null : variacion_pct((float) $tasa, (float) $anterior);

    return $cambio === null ? '—' : ($cambio >= 0 ? '+' : '') . porcentaje($cambio, 2);
}

/** La fecha de una cotizacion hasta el minuto, o «de ejemplo» si nadie actualizo todavia esa tasa. Devuelve HTML. */
function cotizacion_de_tasa(?string $cotizadaEn): string
{
    return $cotizadaEn === null ? '<span class="atenuado">de ejemplo</span>' : e(substr($cotizadaEn, 0, 16));
}

<?php

declare(strict_types=1);

// Los helpers de las vistas para mostrar dinero y tasas de cambio. Se cargan con composer (autoload files).

/**
 * Un monto ya consolidado a USD (los agregados y KPIs siempre lo estan). El signo va antes del simbolo ("-$58.00", no "$-58.00"):
 * los cobros netos pueden dar negativo cuando hay devoluciones.
 */
function dinero_usd(float $monto): string
{
    $monto = round($monto, 2);   // el resto de una resta de decimales (-0.00000001) no es "-$0.00"

    return ($monto < 0 ? '-' : '') . '$' . number_format(abs($monto), 2);
}

/** Formato compacto para espacios angostos, ej. '$12.3K', '$4.2M', '-$4.2M'. */
function dinero_compacto(float $valor): string
{
    $signo = $valor < 0 ? '-' : '';
    $abs = abs($valor);
    if ($abs >= 999_950) {   // desde aca los miles, redondeados, ya dirian "1,000.0K"
        return $signo . '$' . number_format($abs / 1_000_000, 1) . 'M';
    }
    if ($abs >= 1_000) {
        return $signo . '$' . number_format($abs / 1_000, 1) . 'K';
    }
    return dinero_usd($valor);
}

/**
 * Formatea un monto en su moneda original (no convertida), ej. 'MX$1,234.00'. Una moneda sin decimales
 * (el yen, el won) lo muestra entero: '¥1,234 JPY'. Si un monto de esas trae centavos (se cargo antes de que
 * la aplicacion pidiera enteros), los muestra: redondearlo seria mostrar otra cifra de la que esta guardada.
 */
function dinero_en_moneda(float $monto, string $codigoMoneda): string
{
    $simbolo = \App\Repositories\Catalogos\MonedaRepository::simbolo($codigoMoneda);
    $decimales = \App\Repositories\Catalogos\MonedaRepository::decimalesParaMostrar($monto, $codigoMoneda);
    $monto = round($monto, $decimales);   // sin esto, el resto de una resta de decimales se veia como "-0.00"

    return ($monto < 0 ? '-' : '') . $simbolo . number_format(abs($monto), $decimales) . ' ' . $codigoMoneda;
}

/**
 * El <input> del monto de los formularios de boleta y de pago, con los mismos limites que aplica el
 * servidor (ValidacionDeMontos::montoEnRango): de la unidad menor de la moneda (un centavo, una milesima) a
 * ValidacionDeMontos::MONTO_MAXIMO, de a una unidad menor. Asi el
 * navegador rechaza un monto fuera de rango antes de enviarlo, igual que maxlength lo hace con los
 * textos. $valor es lo que se muestra de entrada (lo ya escrito, o el monto guardado) y se escapa aca.
 * $codigoMoneda, cuando ya se sabe (la edicion, y el alta de un pago: la del cliente), hace que una moneda sin decimales
 * (yen, won) pida enteros. Sin ella (el alta de una boleta, donde el cliente se elige en el mismo formulario) acepta
 * hasta milesimas, la moneda mas fina: con pasos de 0.01 el navegador no dejaba escribir 1.505 dinares. El servidor
 * sigue revisando los decimales de cada moneda.
 * Con $mayorQue (las boletas: Dinero::UN_CENTAVO) el minimo es el primer monto de la moneda que lo supera.
 */
function campo_monto(string|int|float|null $valor = null, ?string $codigoMoneda = null, float $mayorQue = 0.0): string
{
    $decimales = $codigoMoneda !== null ? \App\Repositories\Catalogos\MonedaRepository::decimales($codigoMoneda) : 3;
    $sinDecimales = $decimales === 0;
    // El paso es la unidad menor de la moneda: 1 (yen), 0.01 o 0.001 (dinar kuwaiti).
    $paso = $sinDecimales ? '1' : number_format(1 / (10 ** $decimales), $decimales, '.', '');
    $minimo = $sinDecimales || $mayorQue <= 0.0 ? $paso : number_format($mayorQue + (float) $paso, $decimales, '.', '');

    return sprintf(
        '<input type="number" name="monto" id="monto" required min="%s" max="%s" step="%s" value="%s">',
        $minimo,
        // El tope se corta (no se redondea) a los decimales de la moneda: 999999999999.999 en dos decimales es ...99, no 1e12.
        substr(number_format(\App\Dominio\ValidacionDeMontos::MONTO_MAXIMO, 3, '.', ''), 0, 12 + ($decimales > 0 ? 1 + $decimales : 0)),
        $paso,
        e($valor)
    );
}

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

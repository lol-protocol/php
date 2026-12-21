<?php

declare(strict_types=1);

/**
 * Escapa $valor para ponerlo en el HTML de una vista, tanto entre etiquetas como dentro de un atributo
 * (con comillas simples o dobles). Es la unica forma de escapar en las vistas: antes eran 122 llamadas
 * a htmlspecialchars(), y olvidar una es un XSS. Con una sola funcion, revisar que no falte ninguna es
 * buscar las salidas que empiezan con `<?=` y no llaman a e(). Los flags son los que PHP 8.1 aplica por
 * omision; null sale vacio.
 */
function e(string|int|float|null $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE);
}

/**
 * Una tarjeta de indicador (etiqueta chica arriba, valor grande abajo) de las que van en `.grid-kpis`. Las que
 * llevan algo mas (variaciones, enlaces) se escriben a mano en su vista. Los dos textos se escapan aqui.
 */
function tarjeta_kpi(string $etiqueta, string|int|float $valor): string
{
    return '<div class="panel stat-tile">'
        . '<span class="label">' . e($etiqueta) . '</span>'
        . '<span class="value">' . e($valor) . '</span>'
        . '</div>';
}

/** Convierte 'YYYY-MM' a una etiqueta corta en espanol, ej. 'mar 2026'. */
function etiqueta_de_mes(string $ym): string
{
    static $meses = ['01' => 'ene', '02' => 'feb', '03' => 'mar', '04' => 'abr',
        '05' => 'may', '06' => 'jun', '07' => 'jul', '08' => 'ago',
        '09' => 'sep', '10' => 'oct', '11' => 'nov', '12' => 'dic'];
    [$anio, $mes] = explode('-', $ym);
    return ($meses[$mes] ?? $mes) . ' ' . $anio;
}

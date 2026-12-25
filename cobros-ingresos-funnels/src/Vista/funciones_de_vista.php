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
 * Una tarjeta de indicador (etiqueta chica arriba, valor grande abajo) de las que van en `.grid-kpis`, con una linea
 * de $detalle si hace falta: en rojo si $alerta es true, en verde si es false y sin color si es null. Las que llevan
 * algo mas (variaciones, enlaces) se escriben a mano en su vista. Los tres textos se escapan aqui.
 */
function tarjeta_kpi(string $etiqueta, string|int|float $valor, string $detalle = '', ?bool $alerta = null): string
{
    $color = match ($alerta) {
        true => ' critical',
        false => ' good',
        null => '',
    };

    return '<div class="panel stat-tile">'
        . '<span class="label">' . e($etiqueta) . '</span>'
        . '<span class="value">' . e($valor) . '</span>'
        . ($detalle === '' ? '' : '<span class="delta' . $color . '">' . e($detalle) . '</span>')
        . '</div>';
}

/**
 * La unica fila de una tabla sin resultados: $texto (se escapa aqui) a lo ancho de sus $columnas. '' si hay $filas.
 *
 * @param array<mixed> $filas las que muestra la tabla
 */
function fila_vacia(array $filas, int $columnas, string $texto): string
{
    return $filas !== [] ? '' : '<tr><td colspan="' . $columnas . '">' . e($texto) . "</td></tr>\n";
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

/**
 * Las <option> de un <select>: valor => texto, los dos escapados, con la de $elegida marcada. Se comparan como texto
 * (PHP vuelve entera una clave como '3', y del formulario todo llega como texto). Es la unica forma de armarlas:
 * estaba escrito a mano en cada desplegable.
 *
 * @param array<int|string, string> $opciones
 */
function opciones(array $opciones, string|int|null $elegida = null): string
{
    $html = '';
    foreach ($opciones as $valor => $texto) {
        $marca = (string) $valor === (string) $elegida ? 'selected' : '';
        $html .= '<option value="' . e($valor) . '" ' . $marca . '>' . e($texto) . "</option>\n";
    }

    return $html;
}

/**
 * Los clientes de un desplegable de alta como opciones de opciones(): id => «Nombre (email)».
 *
 * @param list<array<string, mixed>> $clientes
 * @return array<int, string>
 */
function opciones_de_clientes(array $clientes): array
{
    $opciones = [];
    foreach ($clientes as $c) {
        $opciones[(int) $c['id']] = "{$c['nombre']} ({$c['email']})";
    }

    return $opciones;
}

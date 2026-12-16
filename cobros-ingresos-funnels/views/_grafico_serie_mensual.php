<?php

use App\Nucleo\Config;

/**
 * Grafico de barras verticales por mes, con 1 o mas series superpuestas en
 * cada mes (ej. ingresos vs. cobros). Usado por dashboard, cobros, pagos y
 * funnel para no repetir el mismo par de foreach + barra_svg en cada uno.
 *
 * @var array  $filas   filas con clave 'mes' (YYYY-MM) + una clave numerica por serie
 * @var array  $series  lista de series: cada una ['clave' => string (la clave en $filas),
 *                       'etiqueta' => string (prefijo del tooltip; '' si hay una sola serie),
 *                       'color' => string (css var)]
 * @var string $formato 'dinero' (Config::dinero) o 'entero' (numero tal cual), para el tooltip
 */

// Se escala por valor absoluto: un mes puede dar negativo (mas devoluciones
// que cobros) y si se lo midiera con el valor crudo la barra quedaria en 0%,
// o sea invisible, igual que un mes sin movimiento.
$maxValor = 1.0;
$hayNegativos = false;
foreach ($filas as $fila) {
    foreach ($series as $serie) {
        $valor = (float) $fila[$serie['clave']];
        $maxValor = max($maxValor, abs($valor));
        $hayNegativos = $hayNegativos || $valor < 0;
    }
}

$formatearValor = $formato === 'dinero'
    ? static fn (float $v): string => Config::dinero($v)
    : static fn (float $v): string => (string) $v;
?>
<div class="chart">
    <?php foreach ($filas as $fila): ?>
        <div class="grupo">
            <?php foreach ($series as $serie): ?>
                <?php $valor = (float) $fila[$serie['clave']]; ?>
                <?= barra_svg(
                    'bar',
                    'height:' . altura_en_pct(abs($valor), $maxValor) . '%',
                    $valor < 0 ? 'var(--critical)' : $serie['color'],
                    ($serie['etiqueta'] !== '' ? $serie['etiqueta'] . ' ' : '')
                        . etiqueta_de_mes($fila['mes']) . ': ' . $formatearValor($valor)
                ) ?>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
<div class="chart-etiquetas">
    <?php foreach ($filas as $fila): ?>
        <span class="grupo-label"><?= etiqueta_de_mes($fila['mes']) ?></span>
    <?php endforeach; ?>
</div>
<?php if ($hayNegativos): ?>
    <?php /* La aclaracion la pone el grafico y no la leyenda de cada pantalla, asi aparece exactamente cuando hay una barra roja y no queda un color sin explicar. */ ?>
    <div class="legend abajo">
        <span class="item"><span class="swatch" style="background:var(--critical)"></span>Mes en negativo (se devolvió más de lo que entró)</span>
    </div>
<?php endif; ?>

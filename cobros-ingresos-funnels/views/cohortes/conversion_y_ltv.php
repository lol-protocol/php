<?php

use App\Nucleo\Config;

/** @var array $cohortes */
/** @var array $ltvPorCohorte */
/** @var int $meses */
/** @var string $desde */
/** @var string $hasta */
/** @var bool $personalizado */
/** @var array{ultima: ?DateTimeImmutable, fuente: ?string, pendientes: list<string>} $tasas */
?>

<h1>Cohortes de conversión</h1>
<p class="subtitulo">De cada cohorte (mes de primera visita), qué porcentaje convirtió a cliente dentro de 0, 1, 2 o 3 meses desde su llegada.</p>
<?php include __DIR__ . '/../_tasas_de_cambio.php'; ?>

<form class="filtros" method="get">
    <input type="hidden" name="page" value="cohortes">
    <?php include __DIR__ . '/../_filtro_fechas.php'; ?>
    <button type="submit">Aplicar</button>
</form>
<?php include __DIR__ . '/../_avisos.php'; ?>

<div class="panel">
    <h2>Conversión acumulada por cohorte</h2>
    <p class="subtitulo"><a href="<?= e(url_con_parametro('page', 'cohortes-csv')) ?>">Exportar CSV</a> · la conversión por cohorte, con el período elegido (conteos, no porcentajes)</p>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Cohorte</th><th class="num">Visitantes</th>
                <th class="num">Mismo mes</th><th class="num">+1 mes</th><th class="num">+2 meses</th><th class="num">+3 meses</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($cohortes as $fila): ?>
                <?php $total = (int) $fila['total']; ?>
                <tr>
                    <td><?= etiqueta_de_mes($fila['cohorte']) ?></td>
                    <td class="num"><?= $total ?></td>
                    <?php foreach (['m0' => 0, 'm1' => 1, 'm2' => 2, 'm3' => 3] as $col => $mesesNecesarios): ?>
                        <?php
                        $definitivo = (int) $fila['meses_cerrados'] > $mesesNecesarios;   // la ventana de la columna ya termino
                        $valor = (int) $fila[$col];
                        $pct = $total > 0 ? $valor / $total * 100 : 0.0;
                        [$fondo, $texto] = color_celda_cohorte($pct);
                        ?>
                        <td class="num cohorte-celda" style="background: <?= $fondo ?>; color: <?= $texto ?>;"<?= $definitivo ? '' : ' title="Todavía no pasó el tiempo de esta columna: el dato puede seguir subiendo."' ?>>
                            <?= $valor ?> (<?= number_format($pct, 0) ?>%)<?= $definitivo ? '' : ' *' ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$cohortes): ?>
                <tr><td colspan="6">Sin datos para este período.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="subtitulo" style="margin-top:14px;">"+1 mes", por ejemplo, es el % que ya había convertido a más tardar un mes después de su primera visita (acumulado, no solo ese mes). Un asterisco (*) marca que aún no pasó el tiempo de esa columna para esa cohorte: el dato puede seguir subiendo.</p>
</div>

<div class="panel">
    <h2>LTV promedio por cohorte de cliente</h2>
    <p class="subtitulo">Valor de vida (histórico, todos los pagos a la fecha) promedio por cliente, agrupado por el mes en que se dio de alta. No se filtra por el período elegido arriba: mezclar cohortes viejas con pocos meses de historia distorsionaría la comparación.</p>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Cohorte (alta)</th><th class="num">Clientes</th><th class="num">LTV promedio (USD)</th></tr>
            </thead>
            <tbody>
            <?php foreach ($ltvPorCohorte as $fila): ?>
                <tr>
                    <td><?= etiqueta_de_mes($fila['cohorte']) ?></td>
                    <td class="num"><?= (int) $fila['clientes'] ?></td>
                    <td class="num"><?= Config::dinero((float) $fila['ltv_promedio']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ltvPorCohorte): ?>
                <tr><td colspan="3">Sin datos de clientes.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

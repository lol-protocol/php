<?php

use App\Dominio\Dinero;
use App\Vista\Etiquetas;

/** @var array $cobrosPorMes */
/** @var array $porMetodo */
/** @var array $pagos */
/** @var int $totalPagos */
/** @var int $totalPaginas */
/** @var int $pagina */
/** @var int $meses */
/** @var string $desde */
/** @var string $hasta */
/** @var bool $personalizado */
/** @var string $cliente */
/** @var array{ultima: ?DateTimeImmutable, fuente: ?string, pendientes: list<string>} $tasas */

$coloresMetodo = ['transferencia' => 'var(--series-1)', 'tarjeta' => 'var(--series-2)', 'efectivo' => 'var(--seq-350)'];
$maxMetodo = 1.0;
foreach ($porMetodo as $fila) {
    $maxMetodo = max($maxMetodo, (float) $fila['total']);
}
$cobradoBruto = array_sum(array_column($porMetodo, 'total'));
$pagosVigentes = array_sum(array_column($porMetodo, 'cantidad'));
$cobradoNeto = $cobradoBruto - $devoluciones;
?>

<h1>Pagos</h1>
<p class="subtitulo">Efectivo cobrado: cuándo entra el dinero y por qué medio.</p>
<?php include __DIR__ . '/../_tasas_de_cambio.php'; ?>

<form class="filtros" method="get">
    <input type="hidden" name="page" value="pagos">
    <?php include __DIR__ . '/../_filtro_fechas.php'; ?>
    <label for="cliente">Cliente</label>
    <input type="search" name="cliente" id="cliente" placeholder="Buscar por nombre..." value="<?= e($cliente) ?>">
    <button type="submit">Aplicar</button>
    <a href="?page=pago-nuevo" style="margin-left:auto;">+ Nuevo pago</a>
</form>
<?php include __DIR__ . '/../_avisos.php'; ?>

<div class="grid grid-kpis">
    <?= tarjeta_kpi(
        'Cobrado neto (período, USD)',
        dinero_usd($cobradoNeto),
        Dinero::cuentaComoCero($devoluciones) ? '' : dinero_usd($cobradoBruto) . ' cobrados − ' . dinero_usd($devoluciones) . ' devueltos'
    ) ?>
    <?= tarjeta_kpi('Devoluciones (período, USD)', dinero_usd($devoluciones), 'Notas de crédito por boletas anuladas que ya estaban cobradas') ?>
    <?= tarjeta_kpi('Pagos registrados', $pagosVigentes) ?>
</div>

<div class="grid grid-2">
    <div class="panel">
        <h2>Cobros por mes</h2>
        <?php
        $filas = $cobrosPorMes;
        $series = [['clave' => 'total', 'etiqueta' => '', 'color' => 'var(--series-2)']];
        $formato = 'dinero';
        include __DIR__ . '/../_grafico_serie_mensual.php';
        ?>
    </div>

    <div class="panel">
        <h2>Por método de pago</h2>
        <?php foreach ($porMetodo as $fila): ?>
            <div class="hbar-row">
                <span class="hbar-label"><?= e(Etiquetas::metodoPago($fila['metodo'])) ?></span>
                <span class="hbar-track">
                    <?= barra_svg(
                        'hbar-fill',
                        'width:' . altura_en_pct((float) $fila['total'], $maxMetodo) . '%',
                        $coloresMetodo[$fila['metodo']] ?? 'var(--series-1)',
                        Etiquetas::metodoPago($fila['metodo']) . ': ' . dinero_usd((float) $fila['total']) . ' (' . $fila['cantidad'] . ')',
                        3
                    ) ?>
                </span>
                <span class="hbar-value"><?= dinero_usd((float) $fila['total']) ?> (<?= $fila['cantidad'] ?>)</span>
            </div>
        <?php endforeach; ?>
        <?php if (!$porMetodo): ?>
            <p class="subtitulo">Sin pagos en este período.</p>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <h2>Detalle de pagos (<?= $totalPagos ?>)</h2>
    <?= enlace_csv('pagos-csv', 'todas las filas con estos filtros, no solo esta página') ?>
    <div class="table-wrap" tabindex="0">
        <table>
            <thead>
            <tr><th>Cliente</th><th>Fecha</th><th>Método</th><th>Origen</th><th class="num">Monto</th><th><span class="solo-lectores">Acciones</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($pagos as $p): ?>
                <tr>
                    <td><?= enlace_a_cliente($p['cliente_id'], $p['cliente']) ?></td>
                    <?php include __DIR__ . '/../_celdas_de_pago.php'; ?>
                    <td class="acciones">
                        <?php if ($p['anulada']): ?>
                            <span class="badge anulada">Anulado</span>
                        <?php else: ?>
                            <a href="?page=pago-editar&id=<?= (int) $p['id'] ?>">Editar</a>
                            <a href="?page=pago-anular&id=<?= (int) $p['id'] ?>">Anular</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?= fila_vacia($pagos, 6, 'No hay pagos para este filtro.') ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../_paginacion.php'; ?>
</div>

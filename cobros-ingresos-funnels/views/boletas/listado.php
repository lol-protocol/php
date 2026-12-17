<?php

use App\Nucleo\Config;
use App\Vista\Etiquetas;

/** @var array $kpis */
/** @var float $carteraPendiente */
/** @var array $antiguedad */
/** @var array $ingresosPorMes */
/** @var array $boletas */
/** @var int $totalBoletas */
/** @var int $totalPaginas */
/** @var int $pagina */
/** @var int $meses */
/** @var string $desde */
/** @var string $hasta */
/** @var bool $personalizado */
/** @var string $estado */
/** @var string $cliente */
/** @var array{ultima: ?DateTimeImmutable, fuente: ?string, pendientes: list<string>} $tasas */
?>

<h1>Cobros e ingresos</h1>
<p class="subtitulo">Ingresos devengados (boletas emitidas) frente al efectivo realmente cobrado, y estado de la cartera. Los totales se consolidan en USD; el detalle muestra la moneda original de cada boleta.</p>
<?php include __DIR__ . '/../_tasas_de_cambio.php'; ?>

<form class="filtros" method="get">
    <input type="hidden" name="page" value="cobros">
    <?php include __DIR__ . '/../_filtro_fechas.php'; ?>
    <label for="estado">Estado</label>
    <select name="estado" id="estado">
        <option value="">Todos</option>
        <?php foreach (Etiquetas::estadosBoleta() as $clave => $etiqueta): ?>
            <option value="<?= $clave ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= $etiqueta ?></option>
        <?php endforeach; ?>
    </select>
    <label for="cliente">Cliente</label>
    <input type="search" name="cliente" id="cliente" placeholder="Buscar por nombre..." value="<?= e($cliente) ?>">
    <button type="submit">Aplicar</button>
    <a href="?page=boleta-nueva" style="margin-left:auto;">+ Nueva boleta</a>
</form>
<?php include __DIR__ . '/../_avisos.php'; ?>

<div class="grid grid-kpis">
    <?= tarjeta_kpi('Facturado (período)', Config::dinero($kpis['facturado'])) ?>
    <?= tarjeta_kpi('Cobrado (período)', Config::dinero($kpis['cobrado'])) ?>
    <?= tarjeta_kpi('Tasa de cobranza', number_format($kpis['tasa_cobranza'] * 100, 1) . '%') ?>
    <?= tarjeta_kpi('Cartera pendiente (a hoy)', Config::dinero($carteraPendiente)) ?>
</div>

<div class="grid grid-2">
    <div class="panel">
        <h2>Ingresos facturados por mes (USD)</h2>
        <?php
        $filas = $ingresosPorMes;
        $series = [['clave' => 'total', 'etiqueta' => '', 'color' => 'var(--series-1)']];
        $formato = 'dinero';
        include __DIR__ . '/../_grafico_serie_mensual.php';
        ?>
    </div>

    <div class="panel">
        <h2>Cartera pendiente por antigüedad (USD)</h2>
        <?php include __DIR__ . '/../_grafico_antiguedad_de_cartera.php'; ?>
    </div>
</div>

<div class="panel">
    <h2>Boletas (<?= $totalBoletas ?>)</h2>
    <p class="subtitulo"><a href="<?= e(url_con_parametros(['page' => 'cobros-csv', 'pagina' => null])) ?>">Exportar CSV</a> · todas las filas con estos filtros, no solo esta página</p>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Cliente</th><th>Concepto</th><th>Emisión</th><th>Vencimiento</th>
                <th class="num">Monto</th><th class="num">Saldo</th><th>Estado</th><th>&nbsp;</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($boletas as $b): ?>
                <tr>
                    <td><a href="?page=cliente&id=<?= (int) $b['cliente_id'] ?>"><?= e($b['cliente']) ?></a></td>
                    <?php include __DIR__ . '/../_celdas_de_boleta.php'; ?>
                    <td class="acciones">
                        <?php if ($b['estado'] !== 'anulada'): ?>
                            <a href="?page=boleta-editar&id=<?= (int) $b['id'] ?>">Editar</a>
                            <a href="?page=boleta-anular&id=<?= (int) $b['id'] ?>">Anular</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$boletas): ?>
                <tr><td colspan="8">No hay boletas para este filtro.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../_paginacion.php'; ?>
</div>

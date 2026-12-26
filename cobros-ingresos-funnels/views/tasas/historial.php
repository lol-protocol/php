<?php

/** @var list<array{tipo: string, texto: string}> $avisos */
/** @var array<string, string> $monedas */
/** @var string $moneda */
/** @var list<array{id: int|string, tasa_a_usd: string, cotizada_en: ?string, fuente: ?string, registrada_en: string, tasa_anterior: ?string}> $filas */
/** @var int $total */
/** @var int $pagina */
/** @var int $totalPaginas */
/** @var array{ultima: ?DateTimeImmutable, fuente: ?string, pendientes: list<string>} $tasas */
?>

<h1>Tasas de cambio · <?= e($moneda) ?></h1>
<p class="subtitulo">Historial de <?= e($monedas[$moneda]) ?>: una fila cada vez que cambió su tasa, la fecha de su cotización o su fuente, de la más reciente a la más antigua. El cambio es el del valor de la moneda en dólares frente a la fila anterior; entre una tasa de ejemplo y una real no se calcula.</p>
<?php include __DIR__ . '/../_tasas_de_cambio.php'; ?>
<?php include __DIR__ . '/_selector.php'; ?>
<?php include __DIR__ . '/../_avisos.php'; ?>

<div class="panel">
    <div class="table-wrap" tabindex="0">
        <table>
            <thead>
            <tr><th scope="col">Cotización</th><th scope="col" class="num">1 USD =</th><th scope="col" class="num">Valor en USD</th><th scope="col" class="num">Cambio</th><th scope="col">Fuente</th><th scope="col">Registrada</th></tr>
            </thead>
            <tbody>
            <?php foreach ($filas as $f): ?>
                <tr>
                    <td><?= cotizacion_de_tasa($f['cotizada_en']) ?></td>
                    <td class="num"><?= e(unidades_por_usd($f['tasa_a_usd'])) ?></td>
                    <td class="num"><?= e(tasa_en_usd($f['tasa_a_usd'])) ?></td>
                    <td class="num"><?= e(cambio_de_tasa($f['tasa_a_usd'], $f['tasa_anterior'])) ?></td>
                    <td><?= $f['fuente'] === null ? '—' : e($f['fuente']) ?></td>
                    <td><?= e(substr($f['registrada_en'], 0, 16)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../_paginacion.php'; ?>
    <?= enlace_csv('tasas-csv', 'todo el historial de la moneda, no solo esta página') ?>
</div>

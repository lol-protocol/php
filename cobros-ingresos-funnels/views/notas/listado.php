<?php

use App\Repositories\Notas\NotaCreditoRepository;

/** @var list<array{tipo: string, texto: string}> $avisos */
/** @var string $estado */
/** @var array{cantidad: int, total_usd: float} $resumen */
/** @var array $notas */
/** @var int $totalNotas */
/** @var int $totalPaginas */
/** @var int $pagina */
?>

<h1>Notas de crédito</h1>
<p class="subtitulo">Devoluciones a clientes por boletas anuladas que ya estaban cobradas. Una nota queda pendiente hasta que anotás el día en que se devolvió la plata.</p>

<form class="filtros" method="get">
    <input type="hidden" name="page" value="notas">
    <label for="estado">Mostrar</label>
    <select name="estado" id="estado">
        <?= opciones(NotaCreditoRepository::ESTADOS, $estado) ?>
    </select>
    <button type="submit">Aplicar</button>
</form>
<?php include __DIR__ . '/../_avisos.php'; ?>

<div class="grid grid-kpis">
    <?= tarjeta_kpi(
        'Pendientes de devolver',
        $resumen['cantidad'],
        $resumen['cantidad'] > 0 ? 'Plata de clientes que todavía no volvió' : 'No se debe ninguna devolución',
        alerta: $resumen['cantidad'] > 0
    ) ?>
    <?= tarjeta_kpi('Total pendiente (USD)', dinero_usd($resumen['total_usd']), 'A la tasa de hoy, como la cartera pendiente') ?>
</div>

<div class="panel">
    <h2><?= e(NotaCreditoRepository::ESTADOS[$estado]) ?> (<?= $totalNotas ?>)</h2>
    <?= enlace_csv('notas-csv', 'todas las notas de este estado, no solo esta página') ?>
    <div class="table-wrap" tabindex="0">
        <table>
            <thead>
            <tr><th scope="col">Emitida</th><th scope="col">Cliente</th><th scope="col">Boleta</th><th scope="col">Motivo</th><th scope="col" class="num">Monto</th><th scope="col">Devolución</th><th scope="col"><span class="solo-lectores">Acciones</span></th></tr>
            </thead>
            <tbody>
            <?php foreach ($notas as $n): ?>
                <tr>
                    <td><?= e($n['fecha']) ?></td>
                    <td><?= enlace_a_cliente($n['cliente_id'], $n['cliente']) ?></td>
                    <td>Boleta #<?= (int) $n['boleta_id'] ?></td>
                    <td><?= e($n['motivo']) ?></td>
                    <td class="num"><?= dinero_en_moneda((float) $n['monto'], $n['moneda_codigo']) ?></td>
                    <td>
                        <?php if ($n['fecha_devolucion'] === null): ?>
                            <span class="badge pendiente">Pendiente</span>
                        <?php else: ?>
                            <span class="badge pagada">Devuelta el <?= e($n['fecha_devolucion']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="acciones">
                        <?php if ($n['fecha_devolucion'] === null): ?>
                            <a href="?page=nota-devolver&id=<?= (int) $n['id'] ?>">Registrar devolución</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?= fila_vacia($notas, 7, $estado === 'pendientes' ? 'No hay devoluciones pendientes.' : 'No hay notas para este filtro.') ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../_paginacion.php'; ?>
</div>

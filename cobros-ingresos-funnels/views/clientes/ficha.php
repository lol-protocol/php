<?php

use App\Dominio\Dinero;
use App\Vista\Etiquetas;

/** @var array $cliente */
/** @var array $boletas */
/** @var array $pagos */
/** @var array $notasCredito */
/** @var array|null $viajeFunnel */

$boletasVigentes = array_filter($boletas, static fn (array $b): bool => !$b['anulada']);
$pagosVigentes = array_filter($pagos, static fn (array $p): bool => !$p['anulada']);
$totalFacturado = array_sum(array_column($boletasVigentes, 'monto'));
$totalDevuelto = array_sum(array_column($notasCredito, 'monto'));
$totalCobrado = array_sum(array_column($pagosVigentes, 'monto')) - $totalDevuelto;
?>

<h1><?= e($cliente['nombre']) ?></h1>
<p class="subtitulo"><a href="?page=clientes">&larr; Volver a Clientes</a></p>
<?php include __DIR__ . '/../_avisos.php'; ?>
<?php $anonimizado = $cliente['anonimizado_en'] !== null; ?>
<?php if ($anonimizado): ?>
    <div class="panel">
        <p>Este cliente está <strong>anonimizado</strong>: se borraron su nombre, email y ciudad. Sus boletas, pagos y notas se conservan y siguen
           sumando en los reportes, pero no se le pueden cargar boletas ni pagos nuevos.</p>
        <?php if ($deshacibleHasta !== null): ?>
            <form method="post" action="?page=cliente-deshacer-anonimizacion&amp;id=<?= (int) $cliente['id'] ?>">
                <?= \App\Http\Csrf::campo() ?>
                <p>Se puede deshacer hasta el <?= e(substr($deshacibleHasta, 0, 16)) ?>; después los datos originales se borran y ya no hay vuelta atrás.</p>
                <button type="submit">Deshacer la anonimización</button>
            </form>
        <?php else: ?>
            <p>Ya no se puede deshacer: pasó el plazo y los datos originales se borraron.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="acciones-ficha">
        <a href="?page=boleta-nueva&amp;cliente_id=<?= (int) $cliente['id'] ?>">+ Nueva boleta</a>
        <a href="?page=pago-nuevo&amp;cliente_id=<?= (int) $cliente['id'] ?>">+ Registrar pago</a>
        <a href="?page=cliente-rango&amp;id=<?= (int) $cliente['id'] ?>">Corregir rango de edad</a>
        <a href="?page=cliente-anonimizar&amp;id=<?= (int) $cliente['id'] ?>">Anonimizar cliente</a>
    </p>
<?php endif; ?>

<div class="panel">
    <h2>Perfil</h2>
    <div class="perfil-grid">
        <div class="campo"><span class="label">Email</span><span class="valor"><?= e($cliente['email']) ?></span></div>
        <div class="campo"><span class="label">País</span><span class="valor"><?= e($cliente['pais_nombre']) ?></span></div>
        <div class="campo"><span class="label">Ciudad</span><span class="valor"><?= e($cliente['ciudad']) ?></span></div>
        <div class="campo"><span class="label">Idioma</span><span class="valor"><?= e($cliente['idioma']) ?></span></div>
        <div class="campo"><span class="label">Género</span><span class="valor"><?= e($cliente['genero']) ?></span></div>
        <?php $rangoAl = new DateTimeImmutable($cliente['rango_de_edad_al']); ?>
        <div class="campo"><span class="label">Rango de edad (calculado el <?= e($rangoAl->format('Y-m-d')) ?>)</span><span class="valor"><?= e($cliente['rango_de_edad']) ?><?php if ($rangoAl < new DateTimeImmutable('-1 year')): ?> <span class="subtitulo">(de hace más de un año: puede haber cambiado)</span><?php endif; ?></span></div>
        <div class="campo"><span class="label">Segmento</span><span class="valor"><?= e($cliente['segmento']) ?></span></div>
        <div class="campo"><span class="label">Cliente desde</span><span class="valor"><?= e($cliente['fecha_alta']) ?></span></div>
        <div class="campo"><span class="label">Moneda</span><span class="valor"><?= e($cliente['moneda_codigo']) ?> (<?= e($cliente['moneda_simbolo']) ?>)</span></div>
    </div>
</div>

<?php if ($viajeFunnel): ?>
<div class="panel">
    <h2>Recorrido por el funnel</h2>
    <p class="subtitulo">
        Llegó por canal <strong><?= e(Etiquetas::canal($viajeFunnel['canal'])) ?></strong>.
    </p>
    <div class="perfil-grid">
        <div class="campo"><span class="label">Visita</span><span class="valor"><?= e($viajeFunnel['fecha_visita']) ?></span></div>
        <div class="campo"><span class="label">Registro</span><span class="valor"><?= e($viajeFunnel['fecha_registro'] ?? '—') ?></span></div>
        <div class="campo"><span class="label">Lead</span><span class="valor"><?= e($viajeFunnel['fecha_lead'] ?? '—') ?></span></div>
        <div class="campo"><span class="label">Conversión</span><span class="valor"><?= e($viajeFunnel['fecha_conversion'] ?? '—') ?></span></div>
    </div>
</div>
<?php endif; ?>

<div class="grid grid-kpis">
    <div class="panel stat-tile">
        <span class="label">Boletas emitidas</span>
        <span class="value"><?= count($boletasVigentes) ?></span>
        <span class="delta"><?= dinero_en_moneda($totalFacturado, $cliente['moneda_codigo']) ?> en total</span>
    </div>
    <div class="panel stat-tile">
        <span class="label">Pagos recibidos</span>
        <span class="value"><?= count($pagosVigentes) ?></span>
        <span class="delta"><?= dinero_en_moneda($totalCobrado, $cliente['moneda_codigo']) ?> neto<?= !Dinero::cuentaComoCero($totalDevuelto) ? ' (ya descontada la devolución)' : '' ?></span>
    </div>
</div>

<div class="panel">
    <h2>Boletas</h2>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Concepto</th><th>Emisión</th><th>Vencimiento</th><th class="num">Monto</th><th class="num">Saldo</th><th>Estado</th></tr>
            </thead>
            <tbody>
            <?php foreach ($boletas as $b): ?>
                <tr>
                    <td><?= e($b['concepto']) ?></td>
                    <td><?= e($b['fecha_emision']) ?></td>
                    <td><?= e($b['fecha_vencimiento']) ?></td>
                    <td class="num"><?= dinero_en_moneda((float) $b['monto'], $b['moneda_codigo']) ?></td>
                    <td class="num"><?= dinero_en_moneda((float) $b['saldo'], $b['moneda_codigo']) ?></td>
                    <td><span class="badge <?= $b['estado'] ?>"><?= Etiquetas::estadoBoleta($b['estado']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$boletas): ?>
                <tr><td colspan="6">Todavía no tiene boletas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <h2>Pagos</h2>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Fecha</th><th>Método</th><th>Origen</th><th class="num">Monto</th><th>Estado</th></tr>
            </thead>
            <tbody>
            <?php foreach ($pagos as $p): ?>
                <tr>
                    <td><?= e($p['fecha_pago']) ?></td>
                    <td><?= e(Etiquetas::metodoPago($p['metodo'])) ?></td>
                    <td><?= $p['boleta_id'] ? 'Boleta #' . (int) $p['boleta_id'] : 'Anticipo' ?></td>
                    <td class="num"><?= dinero_en_moneda((float) $p['monto'], $p['moneda_codigo']) ?></td>
                    <td>
                        <?php if ($p['anulada']): ?>
                            <span class="badge anulada">Anulado</span>
                        <?php else: ?>
                            <span class="badge pagada">Vigente</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$pagos): ?>
                <tr><td colspan="5">Todavía no tiene pagos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($notasCredito): ?>
<div class="panel">
    <h2>Notas de crédito (devoluciones)</h2>
    <p class="subtitulo">Emitidas al anular boletas que ya estaban cobradas. Los pagos originales siguen en el historial de arriba; estas notas son lo que hay que devolverle al cliente, y cada una dice si ya se le devolvió.</p>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Fecha</th><th>Boleta</th><th>Motivo</th><th class="num">Monto</th><th>Devolución</th></tr>
            </thead>
            <tbody>
            <?php foreach ($notasCredito as $n): ?>
                <tr>
                    <td><?= e($n['fecha']) ?></td>
                    <td>Boleta #<?= (int) $n['boleta_id'] ?></td>
                    <td><?= e($n['motivo']) ?></td>
                    <td class="num"><?= dinero_en_moneda((float) $n['monto'], $n['moneda_codigo']) ?></td>
                    <td class="acciones">
                        <?php if ($n['fecha_devolucion'] === null): ?>
                            <span class="badge pendiente">Pendiente</span>
                            <a href="?page=nota-devolver&amp;id=<?= (int) $n['id'] ?>">Registrar devolución</a>
                        <?php else: ?>
                            <span class="badge pagada">Devuelta el <?= e($n['fecha_devolucion']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

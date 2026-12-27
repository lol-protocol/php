<?php

use App\Dominio\Dinero;

/** @var array $boleta */
$anulado = $boleta['anulada'];
$pagado = (float) $boleta['pagado'];
$volverHref = '?page=cobros';
$volverTexto = '&larr; Volver a Cobros e ingresos';
$botonTexto = 'Sí, anular esta boleta';
?>

<h1>Anular boleta #<?= (int) $boleta['id'] ?></h1>
<p class="subtitulo"><a href="<?= $volverHref ?>"><?= $volverTexto ?></a></p>

<div class="panel">
    <?php if ($anulado): ?>
        <p>Esta boleta ya está anulada.</p>
    <?php else: ?>
        <p>¿Seguro que querés anular esta boleta? Queda marcada como anulada y deja de contar en los
           reportes de ingresos y cartera, pero se conserva en el historial.</p>
        <?php if (!Dinero::cuentaComoCero($pagado)): ?>
            <p class="error">
                Esta boleta ya tiene <?= dinero_en_moneda($pagado, $boleta['moneda_codigo']) ?> cobrados.
                Los pagos no se tocan: al anularla se emite una <strong>nota de crédito por ese monto</strong>,
                que queda como devolución pendiente con el cliente y se resta de los cobros del período.
            </p>
        <?php endif; ?>
    <?php endif; ?>
    <table style="margin-bottom:20px;">
        <tr><th scope="row">Cliente</th><td><?= e($boleta['cliente']) ?></td></tr>
        <tr><th scope="row">Concepto</th><td><?= e($boleta['concepto']) ?></td></tr>
        <tr><th scope="row">Monto</th><td><?= dinero_en_moneda((float) $boleta['monto'], $boleta['moneda_codigo']) ?></td></tr>
        <tr><th scope="row">Cobrado</th><td><?= dinero_en_moneda($pagado, $boleta['moneda_codigo']) ?></td></tr>
        <tr><th scope="row">Emisión</th><td><?= e($boleta['fecha_emision']) ?></td></tr>
    </table>
    <?php include __DIR__ . '/../_accion_confirmar.php'; ?>
</div>

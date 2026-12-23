<?php ob_start(); $activa = 2; include __DIR__ . '/_cabecera.php'; ?>
<?= tabla(['Fecha', 'Suceso', 'Lugar'], $sucesos, static fn(array $s): array => [
    esc(fecha($s['fecha'])),
    ancla_suceso($s),
    esc($s['lugar_nombre']),
], 'No hay sucesos registrados en este lugar.') ?>
<?php $content = ob_get_clean(); $title = 'Sucesos · ' . $lugar['nombre']; include __DIR__ . '/../_layout.php';

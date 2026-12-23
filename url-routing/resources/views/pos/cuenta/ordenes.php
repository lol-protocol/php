<?php use App\Support\Dominio\Etiquetas; ob_start(); ?>
<h1>Mis órdenes</h1>
<?php $activa = 2; include __DIR__ . '/_nav.php'; ?>
<?= tabla(['Orden', 'Fecha', 'Estado', 'Total' => 'num'], $ordenes, static fn(array $o): array => [
    $o['codigo'] !== null ? ancla(enlace('orden', $o['codigo']), $o['codigo']) : esc($o['id']),
    esc(fecha((string)$o['creada_en'])),
    esc(Etiquetas::estadoOrden($o['estado'])),
    esc(dinero($o['total_centavos'], $o['moneda'])),
], 'Todavía no has hecho ninguna compra.') ?>
<?php $content = ob_get_clean(); $title = 'Mis órdenes'; include __DIR__ . '/../_layout.php';

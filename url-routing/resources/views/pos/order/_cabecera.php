<?php use App\Support\Dominio\Etiquetas; /* Expects $orden and $activa (0 = detalle, 1 = factura, 2 = seguimiento, 3 = devolución). */ ?>
<h1>Orden <?= esc($orden['codigo']) ?></h1>
<p class="sub"><?= esc(Etiquetas::estadoOrden($orden['estado'])) ?> · <?= esc(fecha((string)$orden['creada_en'])) ?> · <?= esc(dinero($orden['total_centavos'], $orden['moneda'])) ?></p>
<?= secciones('Secciones de la orden', ['Detalle', 'Factura', 'Seguimiento', 'Devolución'], $activa, secciones_de('orden', $orden['codigo'])) ?>

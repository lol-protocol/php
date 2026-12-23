<?php /* Expects $lineas, $moneda and $total (see CheckoutController::resumen()). */ ?>
<?= tabla(['Producto', 'Cantidad' => 'num', 'Subtotal' => 'num'], $lineas, static fn(array $l): array => [
    esc($l['producto_nombre']) . ' <span class="meta">' . esc($l['variante_nombre']) . '</span>',
    (string)(int)$l['cantidad'],
    esc(dinero($l['subtotal_centavos'], $l['moneda'])),
], pie: '<tr><td colspan="2"><strong>Total</strong></td><td class="num"><strong>' . esc(dinero($total, $moneda)) . '</strong></td></tr>') ?>

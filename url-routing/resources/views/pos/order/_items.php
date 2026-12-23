<?php /* Expects $items and $orden. */ ?>
<?= tabla(['Artículo', 'Cantidad' => 'num', 'Precio' => 'num', 'Subtotal' => 'num'], $items, static fn(array $i): array => [
    ancla(enlace('producto', $i['producto_id']), $i['nombre']) . ' <span class="meta">' . esc($i['sku']) . '</span>',
    (string)(int)$i['cantidad'],
    esc(dinero($i['precio_unitario_centavos'], $orden['moneda'])),
    esc(dinero($i['subtotal_centavos'], $orden['moneda'])),
], pie: '<tr><th colspan="3">Total</th><th class="num">' . esc(dinero($orden['total_centavos'], $orden['moneda'])) . '</th></tr>') ?>

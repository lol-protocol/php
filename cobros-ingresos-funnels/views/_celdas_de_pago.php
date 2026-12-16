<?php
/**
 * Las celdas de un pago que comparten el listado de pagos y la ficha del cliente: fecha, metodo, origen y monto.
 * Cada pantalla pone las suyas antes (el cliente) y despues (el estado o las acciones).
 *
 * @var array<string, mixed> $p una fila de PagoRepository
 */
?>
<td><?= e($p['fecha_pago']) ?></td>
<td><?= e(\App\Vista\Etiquetas::metodoPago($p['metodo'])) ?></td>
<td><?= $p['boleta_id'] ? 'Boleta #' . (int) $p['boleta_id'] : 'Anticipo' ?></td>
<td class="num"><?= dinero_en_moneda((float) $p['monto'], $p['moneda_codigo']) ?></td>

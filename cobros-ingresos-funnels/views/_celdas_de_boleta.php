<?php
/**
 * Las celdas de una boleta que comparten el listado de boletas y la ficha del cliente: concepto, fechas, monto,
 * saldo y estado. Cada pantalla pone las suyas antes (el cliente) y despues (las acciones).
 *
 * @var array<string, mixed> $b una fila de BoletaRepository (con saldo y estado)
 */
?>
<td><?= e($b['concepto']) ?></td>
<td><?= e($b['fecha_emision']) ?></td>
<td><?= e($b['fecha_vencimiento']) ?></td>
<td class="num"><?= dinero_en_moneda((float) $b['monto'], $b['moneda_codigo']) ?></td>
<td class="num"><?= dinero_en_moneda((float) $b['saldo'], $b['moneda_codigo']) ?></td>
<td><span class="badge <?= $b['estado'] ?>"><?= \App\Vista\Etiquetas::estadoBoleta($b['estado']) ?></span></td>

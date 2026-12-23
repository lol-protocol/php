<?php
/* The heading of a request of a queue: its number, its state and, while it waits, for how long. Expects $que («Pedido»,
 * «Solicitud»), $fila (id, estado, creado_en) and $estados (state => words). */
?>
    <h2><?= esc($que) ?> n.º <?= esc($fila['id']) ?> · <?= esc($estados[$fila['estado']] ?? $fila['estado']) ?><?php if ($fila['estado'] === 'pendiente'): $creadoEn = $fila['creado_en']; include __DIR__ . '/../_partials/espera.php'; endif; ?></h2>

<?php /* How long a pending request has waited. Expects $creadoEn: the date it arrived (creado_en). */
$dias = intdiv(time() - (int)strtotime((string)$creadoEn), 86400); ?>
        <span class="meta">· <?= $dias === 0 ? 'llegó hoy' : ($dias === 1 ? 'espera hace 1 día' : 'espera hace ' . $dias . ' días') ?></span>
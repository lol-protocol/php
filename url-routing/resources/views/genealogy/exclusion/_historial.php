<?php /* The e-mail to answer to, the temporary block and the history of an exclusion. Expects $s (the request, with `contacto`, `bloqueo` and `eventos`, oldest first) and $hechos (event type => words). */ ?>
        <dt>Correo</dt><dd><?= $s['contacto'] === null ? 'No hay: no lo dejó o ya se borró' : esc($s['contacto']) ?></dd>
<?php if ($s['bloqueo'] !== null): ?>
        <dt>Bloqueo temporal</dt><dd>Pedido el <?= esc($s['bloqueo']['pedido_en']) ?> · <?= $s['bloqueo']['aplicado_en'] === null
            ? '<strong>espera respuesta (dos días hábiles)</strong>'
            : 'aplicado el ' . esc($s['bloqueo']['aplicado_en']) . ' · ' . esc($s['bloqueo']['actor']) ?></dd>
<?php endif; ?>
        <dt>Historial</dt><dd><ul class="lista">
<?php foreach ($s['eventos'] as $e): ?>
            <li><?= esc($e['ocurrido_en']) ?> · <?= esc($hechos[$e['tipo']] ?? $e['tipo']) ?> · <?= esc($e['actor']) ?></li>
<?php endforeach; ?>
        </ul></dd>

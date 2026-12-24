<?php /* The e-mail to answer to and the history of an exclusion. Expects $s (the request, with `contacto` and `eventos`, oldest first) and $hechos (event type => words). */ ?>
        <dt>Correo</dt><dd><?= $s['contacto'] === null ? 'No hay: no lo dejó o ya se borró' : esc($s['contacto']) ?></dd>
        <dt>Historial</dt><dd><ul class="lista">
<?php foreach ($s['eventos'] as $e): ?>
            <li><?= esc($e['ocurrido_en']) ?> · <?= esc($hechos[$e['tipo']] ?? $e['tipo']) ?> · <?= esc($e['actor']) ?></li>
<?php endforeach; ?>
        </ul></dd>

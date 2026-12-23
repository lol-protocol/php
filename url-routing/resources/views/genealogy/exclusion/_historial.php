<?php /* The history of an exclusion. Expects $eventos (its events, oldest first) and $hechos (event type => words). */ ?>
        <dt>Historial</dt><dd><ul class="lista">
<?php foreach ($eventos as $e): ?>
            <li><?= esc($e['ocurrido_en']) ?> · <?= esc($hechos[$e['tipo']] ?? $e['tipo']) ?> · <?= esc($e['actor']) ?></li>
<?php endforeach; ?>
        </ul></dd>

<?php /* Expects $grupo and $activa (0 = ficha, 1 = red, 2 = dispersión). */ ?>
<h1><?= esc($grupo['apellido']) ?></h1>
<p class="sub"><?= (int)$grupo['total_personas'] ?> personas<?= $grupo['origen'] !== null ? ' · origen: ' . esc($grupo['origen']) : '' ?></p>
<?= secciones('Secciones del apellido', ['Ficha', 'Red familiar', 'Dispersión'], $activa, secciones_de('grupo', $grupo['id'])) ?>

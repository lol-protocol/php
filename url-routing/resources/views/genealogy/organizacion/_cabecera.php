<?php /* Expects $organizacion and $activa (0 = ficha, 1 = miembros, 2 = registros). */ ?>
<h1><?= esc($organizacion['nombre']) ?></h1>
<p class="sub"><?= esc(ucfirst($organizacion['tipo'])) ?>
<?= $organizacion['lugar_ruta'] !== null ? ' · ' . ancla_lugar($organizacion['lugar_ruta'], $organizacion['lugar_nombre']) : '' ?>
</p>
<?= secciones('Secciones de la organización', ['Ficha', 'Miembros', 'Registros'], $activa, secciones_de('organizacion', $organizacion['id'])) ?>

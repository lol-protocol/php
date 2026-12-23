<?php /* Expects $registro and $activa (0 = ficha, 1 = fuente). */ ?>
<h1><?= esc($registro['titulo']) ?></h1>
<p class="sub"><?= esc(ucfirst($registro['tipo'])) ?> · <?= esc(fecha($registro['fecha'])) ?>
<?= $registro['lugar_ruta'] !== null ? ' · ' . ancla_lugar($registro['lugar_ruta'], $registro['lugar_nombre']) : '' ?>
</p>
<?= secciones('Secciones del registro', ['Ficha', 'Fuente'], $activa, secciones_de('registro', $registro['id'])) ?>

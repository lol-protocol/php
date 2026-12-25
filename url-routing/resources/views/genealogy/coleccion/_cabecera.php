<?php /* Expects $coleccion and $activa (0 = ficha, 1 = vista, 2 = editar). Editar y el GEDCOM solo se ofrecen al propietario: a un visitante le responderían 401. */ ?>
<h1><?= esc($coleccion['nombre']) ?></h1>
<p class="sub">
    Por <?= esc($coleccion['autor']) ?> · <?= (int)$coleccion['total_personas'] ?> personas
    <?= $coleccion['publica'] ? '' : ' · <strong>privada</strong>' ?>
</p>
<?php $secciones = [0 => 'Ficha', 1 => 'Árbol'] + (es_propietario() ? [2 => 'Editar', 3 => 'Exportar GEDCOM'] : []); ?>
<?= secciones('Secciones de la colección', $secciones, $activa, secciones_de('coleccion', $coleccion['id'])) ?>

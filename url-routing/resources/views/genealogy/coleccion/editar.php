<?php /* Expects $coleccion, $personas, $visibles (how many of them a visitor can see right now), and, to add more, $buscada (the name typed), $candidatas and $hayMas. */ ?>
<?php ob_start(); $activa = 2; include __DIR__ . '/_cabecera.php'; ?>
<dl class="ficha">
    <dt>Nombre</dt><dd><?= esc($coleccion['nombre']) ?></dd>
    <dt>Descripción</dt><dd><?= esc($coleccion['descripcion'] ?? '—') ?></dd>
    <dt>Visibilidad</dt><dd><?= $coleccion['publica'] ? 'Pública' : 'Privada' ?></dd>
    <dt>Lo que ve un visitante</dt><dd><?= (int)$visibles ?> de sus <?= count($personas) ?> personas</dd>
</dl>
<?= abrir_formulario(accion('coleccion', $coleccion['id'], 2), ['publica' => $coleccion['publica'] ? 'no' : 'si']) ?>
<?php if ($coleccion['publica']): ?>
    <p>Si la haces privada, un visitante deja de ver la colección y a las personas que no estén en otra pública.</p>
    <button type="submit">Hacerla privada</button>
<?php else: ?>
    <p>Si la publicas, un visitante verá la colección y a sus personas, menos a las que se ocultan siempre: las que
        pueden estar vivas, murieron hace poco, no tienen fechas o están excluidas.</p>
    <button type="submit">Publicar la colección</button>
<?php endif; ?>
</form>
<p class="meta">El nombre y la descripción todavía no se pueden cambiar desde aquí.</p>
<h2>Agregar personas</h2>
<form action="<?= esc(accion('coleccion', $coleccion['id'], 2)) ?>" method="get">
    <label>Nombre o apellido <input type="search" name="persona" value="<?= esc($buscada) ?>" maxlength="255"></label>
    <button type="submit">Buscar a quién agregar</button>
</form>
<?php if ($coleccion['publica']): ?>
<p>Esta colección es pública: a quien agregues lo verá un visitante, salvo que se oculte siempre.</p>
<?php endif; ?>
<h3><?= $buscada === '' ? 'Las que no están en ninguna colección' : 'Las que coinciden y no están en esta' ?></h3>
<?php $lista = $candidatas; $cambio = 'agregar'; $boton = 'Agregar las marcadas'; $vacio = $buscada === '' ? 'Todas están en alguna colección.' : 'Nadie más coincide.'; include __DIR__ . '/_marcables.php'; ?>
<?php if ($hayMas): ?>
<p class="meta">Hay más: aquí salen las primeras <?= count($candidatas) ?>. Busca por nombre para ver a las demás.</p>
<?php endif; ?>
<h2>Personas de la colección</h2>
<p class="meta">Quitar a alguien no borra su ficha. Si no está en otra colección pública, un visitante deja de verla.</p>
<?php $lista = $personas; $cambio = 'quitar'; $boton = 'Quitar las marcadas'; $vacio = 'Sin personas registradas.'; include __DIR__ . '/_marcables.php'; ?>
<?php $content = ob_get_clean(); $title = 'Editar · ' . $coleccion['nombre']; include __DIR__ . '/../_layout.php';

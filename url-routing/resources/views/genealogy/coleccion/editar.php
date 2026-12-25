<?php /* Expects $coleccion, $personas and $visibles (how many of them a visitor can see right now). */ ?>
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
<p class="meta">El nombre, la descripción y las personas todavía no se pueden cambiar desde aquí.</p>
<h2>Personas</h2>
<?php $lista = $personas; include __DIR__ . '/../_partials/personas.php'; ?>
<?php $content = ob_get_clean(); $title = 'Editar · ' . $coleccion['nombre']; include __DIR__ . '/../_layout.php';

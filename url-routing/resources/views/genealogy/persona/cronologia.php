<?php ob_start(); $activa = 4; include __DIR__ . '/_cabecera.php'; ?>
<?php if ($eventos === []): ?>
<p class="vacio">Sin sucesos registrados.</p>
<?php else: ?>
<table>
    <thead><tr><th>Fecha</th><th>Suceso</th><th>Lugar</th><th>Rol</th></tr></thead>
    <tbody>
<?php foreach ($eventos as $e): ?>
        <tr>
            <td><?= esc(fecha($e['fecha'])) ?></td>
            <td><?= ancla_suceso($e) ?>
<?php if ($e['descripcion'] !== null): ?>
                <div class="meta"><?= esc($e['descripcion']) ?></div>
<?php endif; ?>
            </td>
            <td><?php if ($e['lugar_ruta'] !== null): ?><?= ancla_lugar($e['lugar_ruta'], $e['lugar_nombre']) ?><?php else: ?>—<?php endif; ?></td>
            <td><?= esc($e['rol']) ?></td>
        </tr>
<?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
<?php $content = ob_get_clean(); $title = 'Cronología de ' . $nombreCompleto; include __DIR__ . '/../_layout.php';

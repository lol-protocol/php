<?php ob_start(); $activa = 0; include __DIR__ . '/_cabecera.php'; ?>
<?php if ($hijos !== []): ?>
<h2><?= (int)$lugar['nivel'] === 1 ? 'Regiones' : 'Ciudades' ?></h2>
<?= lista_de_enlaces($hijos, '', static fn(array $h): array => [ancla_lugar($h['ruta'], $h['nombre']), '']) ?>
<?php endif; ?>
<?php $content = ob_get_clean(); $title = $lugar['nombre']; include __DIR__ . '/../_layout.php';

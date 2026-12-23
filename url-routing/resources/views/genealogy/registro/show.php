<?php ob_start(); $activa = 0; include __DIR__ . '/_cabecera.php'; ?>
<h2>Sucesos que documenta</h2>
<?= lista_de_enlaces($sucesos, 'No se ha vinculado a ningún suceso.', static fn(array $s): array => [ancla_suceso($s), fecha($s['fecha'])]) ?>
<?php $content = ob_get_clean(); $title = $registro['titulo']; include __DIR__ . '/../_layout.php';

<?php ob_start(); $activa = 1; include __DIR__ . '/_cabecera.php'; ?>
<?= tabla(['Persona', 'Rol', 'Desde', 'Hasta'], $miembros, static fn(array $m): array => [
    ancla_persona($m),
    esc($m['rol']),
    esc(fecha($m['desde'])),
    esc(fecha($m['hasta'])),
], 'Sin miembros registrados.') ?>
<?php $content = ob_get_clean(); $title = 'Miembros · ' . $organizacion['nombre']; include __DIR__ . '/../_layout.php';

<?php ob_start(); $activa = 1; include __DIR__ . '/_cabecera.php'; ?>
<?= tabla(['Persona', 'Nacimiento', 'Lugar'], $personas, static fn(array $p): array => [
    ancla_persona($p),
    esc(fecha($p['nacimiento'])),
    esc($p['lugar_nombre']),
], 'No hay nacimientos registrados en este lugar.') ?>
<?php $content = ob_get_clean(); $title = 'Personas · ' . $lugar['nombre']; include __DIR__ . '/../_layout.php';

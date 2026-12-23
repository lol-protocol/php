<?php ob_start(); $activa = 4; include __DIR__ . '/_cabecera.php'; ?>
<?= tabla(['Fecha', 'Suceso', 'Lugar', 'Rol'], $eventos, static fn(array $e): array => [
    esc(fecha($e['fecha'])),
    ancla_suceso($e) . ($e['descripcion'] !== null ? '<div class="meta">' . esc($e['descripcion']) . '</div>' : ''),
    $e['lugar_ruta'] !== null ? ancla_lugar($e['lugar_ruta'], $e['lugar_nombre']) : '—',
    esc($e['rol']),
], 'Sin sucesos registrados.') ?>
<?php $content = ob_get_clean(); $title = 'Cronología de ' . $nombreCompleto; include __DIR__ . '/../_layout.php';

<?php ob_start(); $activa = 1; include __DIR__ . '/_cabecera.php'; ?>
<?php
$porId = array_column($personas, null, 'id');
$progenitor = static fn(?int $id): string => $id === null
    ? '—' : ancla(enlace('persona', $id), $porId[$id]['nombres'] ?? 'otro apellido');
?>
<?= tabla(['Persona', 'Padre', 'Madre'], $personas, static fn(array $p): array => [
    ancla_persona($p),
    $progenitor($p['padre_id']),
    $progenitor($p['madre_id']),
], 'Nadie lleva este apellido todavía.') ?>
<?php $content = ob_get_clean(); $title = 'Red · ' . $grupo['apellido']; include __DIR__ . '/../_layout.php';

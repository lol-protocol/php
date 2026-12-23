<?php ob_start(); ?>
<h1>Mis colecciones</h1>
<?php $activa = 1; include __DIR__ . '/_nav.php'; ?>
<?= lista_de_enlaces($colecciones, 'Todavía no tienes colecciones.', static fn(array $c): array => [
    ancla(enlace('coleccion', $c['id']), $c['nombre']),
    (int)$c['total_personas'] . ' personas' . ($c['publica'] ? '' : ' · privada'),
]) ?>
<?php $content = ob_get_clean(); $title = 'Mis colecciones'; include __DIR__ . '/../_layout.php';

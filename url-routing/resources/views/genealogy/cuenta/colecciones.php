<?php /* Expects $colecciones and $sinArbol (how many personas are in no tree). */ ?>
<?php ob_start(); ?>
<h1>Mis colecciones</h1>
<?php $activa = 1; include __DIR__ . '/_nav.php'; ?>
<?= lista_de_enlaces($colecciones, 'Todavía no tienes colecciones.', static fn(array $c): array => [
    ancla(enlace('coleccion', $c['id']), $c['nombre']),
    (int)$c['total_personas'] . ' personas' . ($c['publica'] ? '' : ' · privada'),
]) ?>
<?php if ($sinArbol > 0): ?>
<p class="aviso">Personas que no están en ninguna colección: <?= (int)$sinArbol ?>. Un visitante no las ve hasta que estén en una pública. Se agregan en «Editar», dentro de cada colección.</p>
<?php endif; ?>
<?php $content = ob_get_clean(); $title = 'Mis colecciones'; include __DIR__ . '/../_layout.php';

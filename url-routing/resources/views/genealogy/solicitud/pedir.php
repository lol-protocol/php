<?php
/* Expects $id (the persona), $derechos (key => label), $errores (field => message) and $valores (what was sent, to fill the form again). */
?>
<?php ob_start(); ?>
<h1>Pedir ver, corregir o borrar los datos de una persona</h1>
<p class="sub">Persona: <?= ancla(enlace('persona', $id)) ?></p>
<p>Si esta persona eres tú (o, si ya falleció, eres de su familia), puedes pedir ver qué datos tiene el sitio, que se corrija
alguno o que se borren. No necesitas una cuenta. Lo revisa una persona.</p>
<p><strong>Esto no entrega, cambia ni borra nada por sí solo.</strong> Antes de hacerlo, una persona te escribirá al correo que dejes
y te pedirá un dato que solo tú sabrías, para comprobar que eres quien dice.</p>
<p><a href="<?= esc('/r/' . $id . '/') ?>">¿Lo que quieres es que se oculte una página? Pide su retiro</a></p>
<form action="<?= esc('/s/' . $id . '/') ?>" method="post">
    <?= campo_csrf() ?>
    <?= campo_opciones('derecho', 'Qué quieres pedir', $derechos, $valores, $errores) ?>
    <?= campo_trampa('No rellenes este campo') ?>
<?php
$preguntaDetalle = 'Qué datos y de qué persona';
$preguntaContacto = 'Tu correo, para responderte';
include __DIR__ . '/../_partials/detalle-y-contacto.php';
?>
    <p class="meta">Guardamos tu correo y lo que escribas solo para responder a esta solicitud. No pedimos ningún documento.</p>
    <button type="submit">Enviar la solicitud</button>
</form>
<?php $content = ob_get_clean(); $title = 'Pedir mis datos'; $noindex = true; include __DIR__ . '/../_layout.php';

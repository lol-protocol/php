<?php
/* Expects $id, $errores (field => message) and $valores (what was sent, to fill the form again). Says nothing of who the persona is. */
$solicitantes = ['persona' => 'Soy la propia persona', 'familiar_fallecido' => 'Soy un familiar directo (la persona falleció)', 'apoderado' => 'Soy su apoderado'];
include __DIR__ . '/../_partials/exclusion-etiquetas.php';
?>
<?php ob_start(); ?>
<h1>Pedir no ser mostrada</h1>
<p>Esta solicitud pide que una persona deje de mostrarse en el sitio. Puede hacerla la propia persona, un familiar
    directo si falleció, o su apoderado. <strong>Enviarla no oculta nada por sí sola:</strong> una persona la revisa y,
    solo si la verifica, la persona deja de mostrarse.</p>
<p class="meta">No pedimos tu nombre ni un contacto, y tampoco guardamos nada sobre ti. Por eso no habrá una respuesta por este medio.</p>
<form action="<?= esc('/q/' . $id . '/') ?>" method="post">
    <?= campo_csrf() ?>
    <?= campo_opciones('solicitante', 'Quién pide', $solicitantes, $valores, $errores) ?>
    <?= campo_opciones('motivo', 'Motivo', $etiquetas['motivos'], $valores, $errores) ?>
    <?= campo_trampa('No llenes este campo') ?>
    <button type="submit">Enviar la solicitud</button>
</form>
<?php $content = ob_get_clean(); $title = 'Pedir no ser mostrada'; $noindex = true; include __DIR__ . '/../_layout.php';

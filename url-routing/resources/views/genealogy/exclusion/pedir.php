<?php
/* Expects $id, $errores (field => message) and $valores (what was sent, to fill the form again). Says nothing of who the persona is. */
$valor = static fn(string $campo): string => (string)($valores[$campo] ?? '');
$solicitantes = ['persona' => 'Soy la propia persona', 'familiar_fallecido' => 'Soy un familiar directo (la persona falleció)', 'apoderado' => 'Soy su apoderado'];
$motivos = ['privacidad_personal' => 'Privacidad personal', 'seguridad' => 'Seguridad', 'asociacion_con_familiar' => 'Asociación con un familiar', 'otro' => 'Otro'];
include __DIR__ . '/../_partials/error-de-campo.php';
?>
<?php ob_start(); ?>
<h1>Pedir no ser mostrada</h1>
<p>Esta solicitud pide que una persona deje de mostrarse en el sitio. Puede hacerla la propia persona, un familiar
    directo si falleció, o su apoderado. <strong>Enviarla no oculta nada por sí sola:</strong> una persona la revisa y,
    solo si la verifica, la persona deja de mostrarse.</p>
<p class="meta">No pedimos tu nombre ni un contacto, y tampoco guardamos nada sobre ti. Por eso no habrá una respuesta por este medio.</p>
<form action="<?= esc('/q/' . $id . '/') ?>" method="post">
    <input type="hidden" name="csrf_token" value="<?= esc(get_csrf_token()) ?>">
    <fieldset>
        <legend>Quién pide</legend>
<?php foreach ($solicitantes as $clave => $etiqueta): ?>
        <p><label><input type="radio" name="solicitante" value="<?= esc($clave) ?>"<?= $valor('solicitante') === $clave ? ' checked' : '' ?> required> <?= esc($etiqueta) ?></label></p>
<?php endforeach; ?>
        <?= $error('solicitante') ?>
    </fieldset>
    <fieldset>
        <legend>Motivo</legend>
<?php foreach ($motivos as $clave => $etiqueta): ?>
        <p><label><input type="radio" name="motivo" value="<?= esc($clave) ?>"<?= $valor('motivo') === $clave ? ' checked' : '' ?> required> <?= esc($etiqueta) ?></label></p>
<?php endforeach; ?>
        <?= $error('motivo') ?>
    </fieldset>
    <div style="position:absolute;left:-10000px" aria-hidden="true">
        <label>No llenes este campo <input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label>
    </div>
    <button type="submit">Enviar la solicitud</button>
</form>
<?php $content = ob_get_clean(); $title = 'Pedir no ser mostrada'; $noindex = true; include __DIR__ . '/../_layout.php';

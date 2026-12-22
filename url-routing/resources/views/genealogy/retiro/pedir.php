<?php
/* Expects $tipo, $id, $motivos (key => label), $errores (field => message) and $valores (what was sent, to fill the form again). */
$valor = static fn(string $campo): string => (string)($valores[$campo] ?? '');
include __DIR__ . '/../_partials/error-de-campo.php';
?>
<?php ob_start(); ?>
<h1><?= et('retiro.titulo') ?></h1>
<p class="sub"><?= et('retiro.pagina') ?> <a href="<?= esc(enlace($tipo, $id)) ?>"><?= esc(enlace($tipo, $id)) ?></a></p>
<p><?= et('retiro.intro') ?></p>
<form action="<?= esc('/r/' . $id . '/') ?>" method="post">
    <?= campo_csrf() ?>
    <fieldset>
        <legend><?= et('retiro.motivo') ?></legend>
<?php foreach ($motivos as $clave => $etiqueta): ?>
        <p><label><input type="radio" name="motivo" value="<?= esc($clave) ?>"<?= $valor('motivo') === $clave ? ' checked' : '' ?> required> <?= et('retiro.motivo.' . $clave) ?></label></p>
<?php endforeach; ?>
        <?= $error('motivo') ?>
    </fieldset>
    <div style="position:absolute;left:-10000px" aria-hidden="true">
        <label><?= et('retiro.trampa') ?> <input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label>
    </div>
    <p><label for="detalle"><?= et('retiro.detalle') ?></label><br>
        <textarea id="detalle" name="detalle" rows="6" cols="60" maxlength="2000" required<?= isset($errores['detalle']) ? ' aria-describedby="error-detalle"' : '' ?>><?= esc($valor('detalle')) ?></textarea></p>
    <?= $error('detalle') ?>
    <p><label for="contacto"><?= et('retiro.correo') ?></label><br>
        <input id="contacto" type="email" name="contacto" maxlength="254" required value="<?= esc($valor('contacto')) ?>"<?= isset($errores['contacto']) ? ' aria-describedby="error-contacto"' : '' ?>></p>
    <?= $error('contacto') ?>
    <p class="meta"><?= et('retiro.guardamos') ?></p>
    <button type="submit"><?= et('retiro.enviar') ?></button>
</form>
<?php $content = ob_get_clean(); $title = t('retiro.title'); $noindex = true; $traducida = true; include __DIR__ . '/../_layout.php';

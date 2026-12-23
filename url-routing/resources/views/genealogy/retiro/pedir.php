<?php
/* Expects $tipo, $id, $motivos (key => label), $errores (field => message) and $valores (what was sent, to fill the form again). */
$opciones = [];
foreach (array_keys($motivos) as $clave) {
    $opciones[$clave] = t('retiro.motivo.' . $clave);
}
?>
<?php ob_start(); ?>
<h1><?= et('retiro.titulo') ?></h1>
<p class="sub"><?= et('retiro.pagina') ?> <?= ancla(enlace($tipo, $id)) ?></p>
<p><?= et('retiro.intro') ?></p>
<form action="<?= esc('/r/' . $id . '/') ?>" method="post">
    <?= campo_csrf() ?>
    <?= campo_opciones('motivo', t('retiro.motivo'), $opciones, $valores, $errores) ?>
    <?= campo_trampa(t('retiro.trampa')) ?>
<?php
$preguntaDetalle = t('retiro.detalle');
$preguntaContacto = t('retiro.correo');
include __DIR__ . '/../_partials/detalle-y-contacto.php';
?>
    <p class="meta"><?= et('retiro.guardamos') ?></p>
    <button type="submit"><?= et('retiro.enviar') ?></button>
</form>
<?php $content = ob_get_clean(); $title = t('retiro.title'); $noindex = true; $traducida = true; include __DIR__ . '/../_layout.php';

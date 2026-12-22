<?php ob_start(); ?>
<h1><?= et('retirado.titulo') ?></h1>
<p><?= et('retirado.texto') ?></p>
<?php $content = ob_get_clean(); $title = t('retirado.titulo'); $noindex = true; $traducida = true; include __DIR__ . '/_layout.php';

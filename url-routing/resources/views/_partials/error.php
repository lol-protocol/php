<?php
/* The body of an error page of either site. Expects $estado (the HTTP status), $titulo (plain text), $detalleHtml (HTML
 * already escaped, or '') and $buscar ([url, text]: where to go from here besides the home page). */
?>
<h1><?= esc($estado) ?> - <?= esc($titulo) ?></h1>
<?php if ($detalleHtml !== ''): ?>
<p><?= $detalleHtml ?></p>
<?php endif; ?>
<p><?= ancla('/', t('error.volver_inicio')) ?> · <?= ancla(...$buscar) ?></p>
<?php $title = $titulo; $noindex = true; $sinCanonica = true; $traducida = true;

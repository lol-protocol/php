<?php
/* Expects $estado, $titulo and $detalleHtml: see _partials/error.php and ErrorPage::pagina(). */
ob_start();
$buscar = ['/b/10/', t('error.buscar_personas')];
include __DIR__ . '/../_partials/error.php';
$content = ob_get_clean(); include __DIR__ . '/_layout.php';

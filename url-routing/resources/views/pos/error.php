<?php
/* Expects $estado, $titulo and $detalleHtml: see _partials/error.php and ErrorPage::pagina(). */
ob_start();
$buscar = ['/b/8/', t('error.ver_catalogo')];
include __DIR__ . '/../_partials/error.php';
$content = ob_get_clean(); include __DIR__ . '/_layout.php';

<?php
/* The listing/search page of either site (ConListado): draws it and leaves $content, $title and $scripts for the layout.
 * Expects what listadoDeBusqueda() gives, plus $nombres (type => heading), $vacio (what to say with no results) and
 * $elemento (each row => [link, detail], see lista_de_enlaces()). */
$titulo = $nombres[$tipo] ?? ucfirst($tipo);
$pagina_url = static fn(int $p): string => busqueda($digitos, $query, $p);
ob_start(); ?>
<?php if (!$fragmento): ?>
<h1><?= esc($titulo) ?></h1>
<p class="sub"><?= $query !== '' ? 'Resultados para «' . esc($query) . '»' : 'Todos' ?><?= $pagina > 1 ? ' · página ' . $pagina : '' ?></p>
<?php endif; ?>
<?= lista_de_enlaces($resultados, $vacio, $elemento) ?>
<?php include __DIR__ . '/paginacion.php'; ?>
<?php $content = ob_get_clean(); $title = $titulo; $scripts = ['/b.js'];

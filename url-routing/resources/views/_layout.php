<?php

use App\Support\Web\Flash;
use App\Support\Web\HostParser;
use App\Support\Nucleo\Textos;

/**
 * Page shell shared by both sites. Each view renders its body into $content
 * and sets $title; the per-site layout (genealogy/_layout.php,
 * pos/_layout.php) adds $sitio and $tiposBusqueda and includes this file.
 * A view may set $noindex to keep its page out of search engines, $migas
 * (list of [name, path], the last one null: the page itself) for the
 * breadcrumbs, and $estructurado, a schema.org object (Person, Product...)
 * for search engines. Both go out as JSON-LD too. A site layout may set
 * $pedirRetiro, the URL to ask for the page to be withdrawn, shown at the foot, and $pedirDatos, the URL to ask for the
 * data of the persona the page is about, and $pedirExclusion, the URL to ask for her not to be shown.
 * A view may set $sinCanonica to leave out the canonical and hreflang links: an error page has no address of its own.
 * A view whose whole body goes through t() sets $traducida: only then does the page announce its other languages
 * (hreflang, for the languages that have a lang/ table), take its own subdomain as canonical (when this request's
 * language has a table too) and declare <html lang> in this request's language. Any other page is Spanish text whatever the subdomain: it announces no other language and
 * its canonical is the base-language address.
 * A view may set $scripts, local paths of scripts (public/) to load at the end of the body: the CSP only
 * allows scripts from this origin, so there are no inline ones.
 * The pieces that never change are in _partials/: estilos.php (the CSS), datos-estructurados.php (the JSON-LD) and
 * barra.php (the header with the search box). They share this file's variables.
 */
// The language of what t() says (header, footer: this request's, or Spanish when it has no table) and of the page as a
// whole: this request's when the page is written in it ($traducida), the base one otherwise, because the body of any
// other page is Spanish text under every subdomain. When they differ, header and footer carry their own lang.
$idiomaMarco = Textos::traducido(get_locale()) ? get_locale() : HostParser::IDIOMA_BASE;
$propia = !empty($traducida) && $idiomaMarco === get_locale();
$lang = HostParser::IDIOMAS_CONOCIDOS[$propia ? $idiomaMarco : HostParser::IDIOMA_BASE] ?? HostParser::IDIOMAS_CONOCIDOS[HostParser::IDIOMA_BASE];
$langMarco = HostParser::IDIOMAS_CONOCIDOS[$idiomaMarco] ?? $lang;
$atributoMarco = $langMarco !== $lang ? ' lang="' . esc($langMarco) . '"' : '';
$atributoPagina = $langMarco !== $lang ? ' lang="' . esc($lang) . '"' : ''; // lo de la página dentro de un marco en otro idioma
$flash = (new Flash())->consumir();
// On a search page (/b/...), the box shows that search.
$qActual = isset($query) && is_string($query) ? $query : '';
$tActual = isset($digitos) ? (string)$digitos : (string)array_key_first($tiposBusqueda);
?><!DOCTYPE html>
<html lang="<?= esc($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> · <?= esc($sitio) ?></title>
<?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex">
<?php endif; ?>
<?php $ruta = (string)strtok($_SERVER['REQUEST_URI'] ?? '/', '?'); ?>
<?php if (empty($sinCanonica)): ?>
    <link rel="canonical" href="<?= esc(($propia ? HostParser::origen() : HostParser::origenEnBase()) . $ruta) ?>">
<?php foreach (empty($traducida) ? [] : HostParser::alternos($ruta, true) as $hreflang => $url): ?>
    <link rel="alternate" hreflang="<?= esc($hreflang) ?>" href="<?= esc($url) ?>">
<?php endforeach; ?>
<?php endif; ?>
<?php include __DIR__ . '/_partials/datos-estructurados.php'; ?>
<?php include __DIR__ . '/_partials/estilos.php'; ?>
</head>
<body>
<?php include __DIR__ . '/_partials/barra.php'; ?>
<main>
<?php if (!empty($migas)): ?>
<nav class="meta" aria-label="<?= et('layout.migas') ?>"<?= $atributoMarco ?>>
    <a href="/"><?= et('layout.inicio') ?></a><?php foreach ($migas as [$nombre, $url]): ?> › <?php if ($url === null): ?><span aria-current="page"<?= $atributoPagina ?>><?= esc($nombre) ?></span><?php else: ?><a href="<?= esc($url) ?>"<?= $atributoPagina ?>><?= esc($nombre) ?></a><?php endif; ?><?php endforeach; ?>

</nav>
<?php endif; ?>
<?php if ($flash !== null): ?>
<p class="aviso"><?= esc($flash) ?></p>
<?php endif; ?>
<?= $content ?>
</main>
<?php foreach ($scripts ?? [] as $script): ?>
<script src="<?= esc($script) ?>"></script>
<?php endforeach; ?>
<?php if (!empty($pedirRetiro)): ?>
<footer class="pie meta"<?= $atributoMarco ?>><a href="<?= esc($pedirRetiro) ?>" rel="nofollow"><?= et('layout.pedir_retiro') ?></a><?php if (!empty($pedirDatos)): ?> · <a href="<?= esc($pedirDatos) ?>" rel="nofollow"><?= et('layout.pedir_datos') ?></a><?php endif; ?><?php if (!empty($pedirExclusion)): ?> · <a href="<?= esc($pedirExclusion) ?>" rel="nofollow"><?= et('layout.pedir_exclusion') ?></a><?php endif; ?></footer>
<?php endif; ?>
</body>
</html>

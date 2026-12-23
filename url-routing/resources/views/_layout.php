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
<?php
$jsonLd = isset($estructurado) && is_array($estructurado) ? [['@context' => 'https://schema.org'] + $estructurado] : [];
if (!empty($migas)) {
    $elementos = [];
    foreach (array_merge([[t('layout.inicio'), '/']], $migas) as $i => [$nombre, $url]) {
        $elementos[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $nombre, 'item' => HostParser::origen() . ($url ?? $ruta)];
    }
    $jsonLd[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $elementos];
}
// JSON_HEX_TAG: a "</script>" inside a name can't close the tag.
foreach ($jsonLd as $objeto): ?>
    <script type="application/ld+json"><?= json_encode($objeto, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach; ?>
    <style>
        :root { --fg: #1c1c1e; --muted: #6b6b70; --bg: #fff; --line: #e3e3e6; --accent: #2457c5; --soft: #f5f6f8; }
        @media (prefers-color-scheme: dark) {
            :root { --fg: #ececef; --muted: #9a9aa2; --bg: #141416; --line: #2c2c31; --accent: #8fb0ff; --soft: #1d1d21; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 16px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif; color: var(--fg); background: var(--bg); }
        /* Un enlace dentro de un texto no se distingue solo por el color (WCAG 1.4.1): va subrayado. Los de la barra no. */
        a { color: var(--accent); text-decoration: underline; text-underline-offset: .15em; }
        a:hover { text-decoration-thickness: 2px; }
        header a, .marca, nav.acciones a { text-decoration: none; }
        header a:hover, nav.acciones a:hover { text-decoration: underline; }
        .solo-lector { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        header { border-bottom: 1px solid var(--line); background: var(--soft); }
        .barra { max-width: 60rem; margin: 0 auto; padding: .75rem 1rem; display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; align-items: center; }
        .marca { font-weight: 700; color: var(--fg); }
        .barra form { display: flex; gap: .4rem; flex: 1 1 18rem; }
        .barra input, .barra select, .barra button { font: inherit; padding: .35rem .55rem; border: 1px solid var(--line); border-radius: .4rem; background: var(--bg); color: var(--fg); }
        .barra input { flex: 1; min-width: 0; }
        main { max-width: 60rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        h1 { margin: 0 0 .25rem; font-size: 1.75rem; line-height: 1.2; }
        h2 { margin: 2rem 0 .75rem; font-size: 1.15rem; }
        .sub { color: var(--muted); margin: 0 0 1.25rem; }
        nav.acciones { display: flex; flex-wrap: wrap; gap: .5rem; margin: 0 0 1.5rem; }
        nav.acciones a { padding: .25rem .7rem; border: 1px solid var(--line); border-radius: 999px; font-size: .9rem; }
        nav.acciones a[aria-current] { background: var(--accent); border-color: var(--accent); color: var(--bg); }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .45rem .5rem; border-bottom: 1px solid var(--line); vertical-align: top; }
        th { font-size: .85rem; color: var(--muted); font-weight: 600; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        ul.lista { list-style: none; padding: 0; margin: 0; }
        ul.lista li { padding: .4rem 0; border-bottom: 1px solid var(--line); }
        .meta { color: var(--muted); font-size: .9rem; }
        .vacio { color: var(--muted); font-style: italic; }
        dl.ficha { display: grid; grid-template-columns: max-content 1fr; gap: .35rem 1.25rem; margin: 0; }
        dl.ficha dt { color: var(--muted); }
        dl.ficha dd { margin: 0; min-width: 0; overflow-wrap: anywhere; }
        .aviso { padding: .75rem 1rem; border: 1px solid var(--line); border-radius: .5rem; background: var(--soft); }
        .muestra { display: inline-block; width: 1em; height: 1em; border: 1px solid var(--line); border-radius: .2em; vertical-align: -.15em; }
        ul.arbol, ul.arbol ul { list-style: none; margin: 0; padding-left: 1.25rem; border-left: 1px solid var(--line); }
        ul.arbol { padding-left: 0; border: 0; }
        ul.arbol li { padding: .2rem 0; }
        footer.pie { max-width: 60rem; margin: 0 auto; padding: 0 1rem 2rem; }
    </style>
</head>
<body>
<header<?= $atributoMarco ?>>
    <div class="barra">
        <a class="marca" href="/"><?= esc($sitio) ?></a>
        <form action="/" method="get" role="search">
            <select name="t" aria-label="<?= et('layout.tipo') ?>">
<?php foreach ($tiposBusqueda as $digitos => $etiqueta): ?>
                <option value="<?= esc($digitos) ?>"<?= (string)$digitos === $tActual ? ' selected' : '' ?>><?= esc($etiqueta) ?></option>
<?php endforeach; ?>
            </select>
            <input type="search" name="q" value="<?= esc($qActual) ?>" placeholder="<?= et('layout.buscar_ph') ?>" aria-label="<?= et('layout.buscar') ?>">
            <button type="submit"><?= et('layout.buscar') ?></button>
        </form>
<?php foreach ($navExtra ?? [] as $enlace): ?>
        <a href="<?= esc($enlace['href']) ?>"><?= esc($enlace['label']) ?></a>
<?php endforeach; ?>
        <a href="<?= esc(cuenta()) ?>"><?= et('layout.mi_cuenta') ?></a>
    </div>
</header>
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

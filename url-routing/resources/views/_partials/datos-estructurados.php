<?php

use App\Support\Web\HostParser;

/** Los datos estructurados (schema.org) de la página, como JSON-LD: lo que pide $estructurado y las migas. Lo incluye _layout.php. */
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

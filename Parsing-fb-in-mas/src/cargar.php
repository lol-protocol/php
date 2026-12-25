<?php

declare(strict_types=1);

// Sin Composer: el proyecto no tiene dependencias propias, pero PHP necesita estas extensiones (en Ubuntu:
// `apt install php8.3-cli php8.3-mbstring php8.3-xml`). Sin ellas el error sería un «undefined function» poco claro.
$faltan = array_filter(['mbstring', 'dom', 'libxml'], static fn (string $e): bool => !extension_loaded($e));
if ($faltan !== []) {
    fwrite(STDERR, 'Falta la extensión de PHP: ' . implode(', ', $faltan) . " (ver «Requisitos» en README.md).\n");
    exit(2);
}

foreach ([
    'Json', 'Fechas', 'Sensibles', 'Revision', 'Perfil', 'Metadatos', 'Analizador/Campos', 'Analizador/Direccion', 'Analizador',
    'Facebook', 'LinkedIn', 'Twitter', 'Instagram', 'TikTok', 'YouTube', 'GitHub', 'Pinterest', 'Bluesky', 'Threads',
    'WikiTree', 'FindAGrave', 'BillionGraves', 'Mastodon', 'Generico', 'Detector', 'Diagnostico', 'WikiTreeApi', 'Lote', 'Exclusiones', 'Cli', 'Purga', 'WikidataEntidad', 'Wikidata', 'OpcionesCruce', 'IndiceCruce', 'Cruce',
] as $clase) {
    require_once __DIR__ . "/$clase.php";
}

// `Cruce` usa el plegado fonético de ../defamatory-content-review (como phone-directory/).
spl_autoload_register(static function (string $clase): void {
    $prefijo = 'DefamatoryContentReview\\';
    if (str_starts_with($clase, $prefijo)) {
        $ruta = __DIR__ . '/../../defamatory-content-review/src/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
        if (is_file($ruta)) {
            require $ruta;
        }
    }
});

<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;

/** Páginas sin datos, demasiado largas o mal formadas. */
return [
    'páginas sin datos' => static function (): void {
        $v = Detector::analizar(muestra('vacia'))->aArreglo();
        igual('página de inicio de sesión: sin nombre', null, $v['nombre']);
        igual('página de inicio de sesión: avisa', true, str_starts_with($v['avisos'][0] ?? '', 'sin nombre'));
        try {
            Detector::analizar(muestra('desconocida'));
            igual('página desconocida: lanza', true, false);
        } catch (RuntimeException) {
            igual('página desconocida: lanza', true, true);
        }
    },

    'descripción larga' => static function (): void {
        $largo = '<html><head><link rel="canonical" href="https://x.com/uno"><meta property="og:title" content="Uno (@uno) / X"><meta property="og:description" content="' . str_repeat('a', 900) . '"></head></html>';
        igual('descripción recortada a 500', 500, mb_strlen(Detector::analizar($largo)->descripcion ?? ''));
    },

    'entrada hostil: no revienta' => static function (): void {
        foreach (['', '<<<', "\0\0", '<script type="application/ld+json">{no es json</script>'] as $i => $basura) {
            try {
                Detector::analizar($basura);
            } catch (RuntimeException) {
            }
            igual("entrada rara $i no revienta", true, true);
        }
    },
];

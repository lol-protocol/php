<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;
use ParsingFbInMas\Metadatos;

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

    'JSON-LD: el tipo «Person» también se reconoce con su prefijo o su dirección completa' => static function (): void {
        foreach (['"Person"', '"schema:Person"', '"https://schema.org/Person"', '["Thing","http://schema.org/Person"]'] as $tipo) {
            $html = '<script type="application/ld+json">{"@context":"https://schema.org","@type":' . $tipo . ',"name":"Ana Ejemplo","deathDate":"1900-01-02"}</script>';
            igual("JSON-LD: el tipo $tipo es una persona", 'Ana Ejemplo', Metadatos::leer($html)['persona']['nombre'] ?? null);
        }
        foreach (['"PersonalAssistant"', '"Organization"', '"MyPerson"'] as $tipo) {
            $html = '<script type="application/ld+json">{"@type":' . $tipo . ',"name":"Otra cosa","deathDate":"1900-01-02"}</script>';
            igual("JSON-LD: el tipo $tipo no es una persona", null, Metadatos::leer($html)['persona']);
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

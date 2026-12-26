<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;
use ParsingFbInMas\Metadatos;

/** Páginas sin datos, demasiado largas o mal formadas. */
return [
    'codificaciones: una página que no es UTF-8 no se lee con las letras rotas' => static function (): void {
        $pagina = static fn (string $cabeza, string $titulo): string => '<html><head>' . $cabeza . '<link rel="canonical" href="https://www.facebook.com/ana.ej"><meta property="og:title" content="' . $titulo . '"></head></html>';
        $nombre = static fn (string $html): ?string => Detector::analizar($html, '2026-12-26', false)->nombre;
        igual('codificación: Latin-1 sin declarar', 'José Muñoz', $nombre($pagina('', "Jos\xe9 Mu\xf1oz")));
        igual('codificación: Latin-1 declarado (iso-8859-1)', 'José Muñoz', $nombre($pagina('<meta charset="iso-8859-1">', "Jos\xe9 Mu\xf1oz")));
        igual('codificación: Windows-1252 declarado en http-equiv', 'José Muñoz', $nombre($pagina('<meta http-equiv="Content-Type" content="text/html; charset=windows-1252">', "Jos\xe9 Mu\xf1oz")));
        igual('codificación: Windows-1251 declarado (cirílico)', 'Иван', $nombre($pagina('<meta charset="windows-1251">', "\xc8\xe2\xe0\xed")));
        igual('codificación: UTF-8 correcto no se toca', 'José Muñoz', $nombre($pagina('<meta charset="utf-8">', 'José Muñoz')));
        igual('codificación: UTF-8 que declara otra cosa por error se lee como UTF-8', 'José Muñoz', $nombre($pagina('<meta charset="iso-8859-1">', 'José Muñoz')));
        igual('codificación: UTF-8 con un byte malo solo pierde ese byte', 'José Mu?oz', $nombre($pagina('<meta charset="utf-8">', "Jos\xc3\xa9 Mu\xf1oz")));
    },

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

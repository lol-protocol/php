<?php

declare(strict_types=1);

use ParsingFbInMas\Diagnostico;

/** Diagnóstico para validar contra páginas reales, sin mostrar datos de nadie. */
return [
    'informe y esqueleto' => static function (): void {
        $inf = Diagnostico::informe(muestra('facebook'));
        igual('diagnóstico: qué analizador y qué campos', ['facebook', true, true, false], [$inf['analizador'], $inf['campos']['nombre'], $inf['campos']['descripcion'], $inf['campos']['titular']]);
        igual('diagnóstico: lista las etiquetas que encontró', ['og:title', 'og:description'], $inf['etiquetas']);
        igual('diagnóstico: la URL sale con la ruta enmascarada', 'https://www.facebook.com/xxx.xxxxxxx/', $inf['url']);
        igual('diagnóstico: el informe no trae el nombre ni el usuario', false, str_contains((string) json_encode($inf), 'ana.ejemplo') || str_contains((string) json_encode($inf), 'Ana Ejemplo'));
        igual('diagnóstico: una página que ningún analizador reconoce lo dice', [null, true], [Diagnostico::informe(muestra('desconocida'))['analizador'], Diagnostico::informe(muestra('desconocida'))['avisos'] !== []]);
        igual('diagnóstico: detecta JSON-LD y la persona', [true, true], [Diagnostico::informe(muestra('obituario'))['datos_estructurados']['json_ld'], Diagnostico::informe(muestra('obituario'))['datos_estructurados']['persona']]);
        $esq = Diagnostico::esqueleto(muestra('twitter'));
        igual('esqueleto: conserva las etiquetas y la forma, sin letras ni dígitos reales', true, str_contains($esq, 'etiqueta og:title = xxxx xxxxxxx (@xxxxxxxxxxx) / x') && !str_contains($esq, 'Dana') && !str_contains($esq, 'danaejemplo'));
        igual('esqueleto: enmascara dígitos y conserva la puntuación', 'xxx-99 (xx) 9', Diagnostico::enmascarar('Ana-12 (de) 7'));
        igual('esqueleto: enmascara también letras con tilde y eñes', 'xxxxx xxxxx', Diagnostico::enmascarar('María Muñoz'));
        igual('esqueleto: de una persona fallecida enmascara también sus fechas y lugares', true, str_contains(Diagnostico::esqueleto(muestra('billiongraves')), 'persona.muerte = 9999-99-99') && !str_contains(Diagnostico::esqueleto(muestra('billiongraves')), '1921'));
    },

    'diagnostico.php' => static function (): void {
        $tmp = carpetaTemporal();
        [$codigo, $salida] = correr('diagnostico', [MUESTRAS . '/facebook.html']);
        $informeCli = json_decode(implode("\n", $salida), true);
        igual('diagnostico.php: escribe el informe en JSON', [0, 'facebook'], [$codigo, is_array($informeCli) ? ($informeCli['analizador'] ?? null) : null]);
        [$codigo, $salida] = correr('diagnostico', ['--esqueleto', MUESTRAS . '/twitter.html']);
        igual('diagnostico.php --esqueleto: sin datos reales', [0, false], [$codigo, str_contains(implode("\n", $salida), 'danaejemplo')]);
        [$codigo] = correr('diagnostico', ['https://x.com/alguien']);
        igual('diagnostico.php: rechaza una URL', 2, $codigo);
        [$codigo] = correr('diagnostico', ["$tmp/no-existe.html"]);
        igual('diagnostico.php: un archivo que no existe sale con 1', 1, $codigo);
    },
];

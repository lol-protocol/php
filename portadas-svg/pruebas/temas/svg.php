<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Svg;

/** Pruebas de Svg: números, escapes y líneas. */

return [
    'Svg::n quita ceros sobrantes y el signo de -0' => function (): void {
        igual('135', Svg::n(135.0));
        igual('4.8', Svg::n(4.8));
        igual('461.6', Svg::n(461.6));
        igual('0', Svg::n(-0.0001));
    },

    'Svg::e escapa las comillas, el ángulo y el ampersand' => function (): void {
        igual('&lt;a &quot;x&quot;&gt; &amp; y', Svg::e('<a "x"> & y'));
    },

    'Svg::lineas conserva las líneas en blanco con un espacio de no ruptura' => function (): void {
        contiene(Svg::lineas(['a', '', 'b'], 0.0, 1.0, 1.35), "\u{00A0}", 'la línea vacía no lleva espacio');
    },

    'Svg::e quita los caracteres que XML no admite' => function (): void {
        // El salto de página y el tabulador vertical, típicos al copiar de un PDF, se leen como espacio.
        igual('a b c', Svg::e("a\x0Cb\x0Bc"));
        igual('abc', Svg::e("a\x01b\x00c"));
        igual("a\u{FFFD}b", Svg::e("a\xFFb"));
    },
];

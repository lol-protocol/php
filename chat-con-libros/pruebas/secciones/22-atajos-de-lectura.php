<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: los atajos con que se lee rápido un libro largo dan lo mismo que mirar el texto entero.
 */

use ChatLibros\Libros\TextoPlano;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Plegado;

echo "Atajos de lectura\n";
$bordes = ['', ' ', "\t", "\0", "\x7F", "\u{85}", "\u{A0}", "\u{2003}", "\u{3000}", 'a', '~', '!', 'é', '。', '»'];
$distintos = [];
foreach ($bordes as $antes) {
    foreach ($bordes as $despues) {
        $texto = $antes . 'x y' . $despues;
        if (Lineas::recortar($texto) !== preg_replace('/^[\p{Z}\p{Cc}]+|[\p{Z}\p{Cc}]+$/Du', '', $texto)) {
            $distintos[] = bin2hex($texto);
        }
    }
}
comprobar('recortar quita lo mismo con cualquier borde, sea ASCII o no', $distintos === [], implode(' ', $distintos));

$largas = array_filter(
    array_merge(...array_map(static fn (Idioma $i): array => $i->frases('abreviaturas'), Idioma::todos())),
    static fn (string $a): bool => strlen($a) + 5 > Ventanas::BYTES_DE_ABREVIATURA, // su punto y la letra de antes (hasta 4 bytes)
);
comprobar('toda abreviatura de los perfiles cabe en el final que se mira', $largas === [], implode(' ', $largas));
$relleno = str_repeat('ñ', 60);
comprobar('una abreviatura al final de una oración larga con acentos se reconoce igual, y una palabra que termina como ella, no',
    Ventanas::oraciones("$relleno vio al Sr. Pérez.") === ["$relleno vio al Sr. Pérez."]
    && Ventanas::oraciones("$relleno. Volvió.") === ["$relleno.", 'Volvió.']
    && Ventanas::oraciones("{$relleno}Sr. Volvió.") === ["{$relleno}Sr.", 'Volvió.']);
comprobar('un texto que mezcla las dos puntuaciones se corta con las dos',
    Ventanas::oraciones('Dijo que sí. Luego calló.你好。再见！') === ['Dijo que sí.', 'Luego calló.你好。', '再见！']);

$etiquetas = array_filter(
    array_merge(...array_map(static fn (Idioma $i): array => $i->etiquetas('capitulo'), Idioma::todos())),
    static fn (string $e): bool => mb_strlen(Plegado::plegar($e)) * 2 > TextoPlano::LETRAS_DE_ENCABEZADO, // la mitad queda para marcas combinantes
);
comprobar('toda palabra de «capítulo» cabe en el comienzo que se mira', $etiquetas === [], implode(' ', $etiquetas));
comprobar('un encabezado largo o con los acentos sueltos abre capítulo, y un párrafo que solo se le parece, no',
    TextoPlano::abreCapituloEnCualquierIdioma('Capítulo 3: ' . str_repeat('de cómo siguió ', 20))
    && TextoPlano::abreCapituloEnCualquierIdioma("CAPI\u{301}TULO IV")
    && !TextoPlano::abreCapituloEnCualquierIdioma('Capitulos hubo muchos, ' . str_repeat('y capítulo ', 20)));

<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: un EPUB mal cerrado con el capítulo entero en un encabezado, y las preguntas de reglas que siguen a otra.
 * Usa: $raiz.
 */

use ChatLibros\Chat\Seguimiento;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\XhtmlAPasajes;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Intenciones;

echo "Encabezados enormes y resúmenes que siguen a otra pregunta\n";
$enorme = str_repeat('palabra (x) ', 5000);
$deEnorme = XhtmlAPasajes::pasajes("<body><h1>$enorme</h1><p>Texto del capítulo.</p></body>", 'Capítulo 1');
comprobar('un encabezado enorme no rompe la lectura ni es el título', array_column($deEnorme, 'capitulo') === ['Capítulo 1']);
$deTocEnorme = XhtmlAPasajes::pasajes('<body><h1>Capítulo 1</h1><p>Texto del capítulo.</p></body>', $enorme);
comprobar('un título enorme en la tabla de contenido deja mandar al encabezado', array_column($deTocEnorme, 'capitulo') === ['Capítulo 1']);
$frasesDeResumen = ['es' => '¿Y un resumen?', 'en' => 'And what is it about?', 'fr' => 'Et un résumé ?', 'it' => 'E un riassunto?', 'pt' => 'E um resumo?'];
comprobar('«¿Y un resumen?» pide el resumen, en cada idioma', array_filter($frasesDeResumen,
    static fn (string $p, string $codigo): bool => Intenciones::de(Idioma::cargar($codigo), $p) !== 'resumen', ARRAY_FILTER_USE_BOTH) === []);
$espanol = Idioma::cargar('es');
comprobar('«¿Y un resumen de la carta?» busca la carta, no el resumen del libro', Intenciones::de($espanol, '¿Y un resumen de la carta?') === null
    && $espanol->terminos(Intenciones::loQueSeBusca($espanol, '¿Y un resumen de la carta?')) === $espanol->terminos('carta'));
$cvItaliano = Biblioteca::conversadorDeRuta($raiz, "$raiz/datos/estaticos/ejemplos/muestra-it.txt");
$seguidoItaliano = new Seguimiento($cvItaliano);
comprobar('en italiano, «Allora la sorella?» busca pasajes de la hermana, y «Allora?» sigue con lo anterior',
    array_filter($seguidoItaliano->pasajes('Allora la sorella?', 'Che cosa diceva la lettera?'), static fn (array $p): bool => !str_contains($p['texto'], 'sorella')) === []
    && $seguidoItaliano->pasajes('Allora?', 'Che cosa diceva la lettera?') !== []);

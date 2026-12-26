<?php
declare(strict_types=1);

/* Parte de pruebas/ejecutar.php: una cita dice lo que dice el libro (horas, versículos, signos) y el capítulo de un EPUB lleva su número. */

use ChatLibros\Estilo\ElectorDeOracion;
use ChatLibros\Estilo\RayasDeDialogo;
use ChatLibros\Libros\Ventanas;
use ChatLibros\Libros\XhtmlAPasajes;
use ChatLibros\Texto\Idioma;

echo "Citas sin retoques\n";
$espanol = Idioma::cargar('es');
$chino = Idioma::cargar('zh');
$larga = 'Según Juan 3:16, ' . str_repeat('la gente caminaba despacio por la calle larga y ', 7) . 'se fue; el relojero salió a las 12:30 con su martillo.';
comprobar('una oración larga se recorta por «;» y «:», pero no dentro de «3:16» ni de «12:30»',
    (new ElectorDeOracion($espanol))->elegir($larga, $espanol->terminos('relojero martillo')) === $larga);
$enChino = str_repeat('春天的花開了，', 18) . '他走了；黛玉在園中哭泣。';
comprobar('en chino, dos cláusulas seguidas se citan sin un espacio en medio',
    (new ElectorDeOracion($chino))->elegir($enChino, $chino->terminos('黛玉哭泣')) === $enChino);

$dialogos = array_map(RayasDeDialogo::aComillas(...), [
    '—¿Vienes? —preguntó Ana—. Es tarde.', '—No lo sé. —dijo Ana—. Vete.', '—No —dijo Ana—. Vete.', '—¿Vienes? —preguntó Ana—, que es tarde.',
]);
comprobar('al pasar un diálogo a comillas no salen «?.» ni «..»', $dialogos === [
    'Ana preguntó: «¿Vienes? Es tarde.»', 'Ana dijo: «No lo sé. Vete.»', 'Ana dijo: «No. Vete.»', 'Ana preguntó: «¿Vienes?, que es tarde.»',
], implode(' | ', $dialogos));

$cortos = [['capitulo' => 'x', 'texto' => '他說。'], ['capitulo' => 'x', 'texto' => '「好。」']];
comprobar('dos párrafos cortos en chino se unen sin espacio, en un EPUB y en las ventanas de un libro largo',
    XhtmlAPasajes::unirCortos($cortos)[0]['texto'] === '他說。「好。」' && Ventanas::unirCortos($cortos, 50)[0]['texto'] === '他說。「好。」');

$capitulos = static fn (string $html, ?string $toc): array => array_column(XhtmlAPasajes::pasajes("<html><body>$html</body></html>", $toc), 'capitulo');
$dosEncabezados = '<h1>Capítulo 1</h1><h2>El relojero</h2><p>Hola.</p><h2>Otra parte</h2><p>Fin.</p>';
comprobar('EPUB: el número y el nombre de un capítulo en dos encabezados seguidos dan un solo título, con tabla de contenido o sin ella',
    $capitulos($dosEncabezados, null) === ['Capítulo 1: El relojero', 'Otra parte'] && $capitulos($dosEncabezados, 'Capítulo 1') === ['Capítulo 1: El relojero', 'Otra parte']
    && $capitulos($dosEncabezados, 'Capítulo 1. El relojero') === ['Capítulo 1. El relojero', 'Otra parte']);
comprobar('EPUB: «Capítulo 1» y «Capítulo 2» seguidos no se juntan, ni dos encabezados con texto en medio',
    $capitulos('<h1>Capítulo 1</h1><h2>Capítulo 2</h2><p>Hola.</p>', null) === ['Capítulo 2']
    && $capitulos('<h1>Capítulo 1</h1><p>Hola.</p><h2>La carta</h2><p>Fin.</p>', null) === ['Capítulo 1', 'La carta']);

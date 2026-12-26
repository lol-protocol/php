<?php
declare(strict_types=1);

/* Parte de pruebas/ejecutar.php: líneas que parecen abrir un capítulo y son texto, en un .txt, un Word o un PDF. */

use ChatLibros\Libros\AdornosDePagina;
use ChatLibros\Libros\DocumentoATexto;
use ChatLibros\Libros\EtiquetasDeLibro;
use ChatLibros\Libros\Libro;

echo "Encabezados que no lo son\n";
$leidos = static fn (Libro $l): array => array_map(static fn (array $p): string => "{$p['capitulo']}: {$p['texto']}", $l->pasajes);

$cortado = $leidos(Libro::desdeTexto("Título: T\n\nComo se dijo en el\ncapítulo anterior, la casa\nestaba vacía.\nCapítulo 2\nLlovía.\n"));
comprobar('«capítulo anterior» en medio de un párrafo es texto, y «Capítulo 2» pegado debajo de él abre capítulo',
    $cortado === ['Inicio: Como se dijo en el capítulo anterior, la casa estaba vacía.', 'Capítulo 2: Llovía.'], implode(' | ', $cortado));

$parrafoLargo = 'Capítulo 3 de la ley de relojes dice que ' . str_repeat('nadie paga por un reloj parado y ', 5) . 'así fue.';
comprobar('un párrafo largo que empieza por «Capítulo 3 de…» es texto; un título largo con su número aparte, no',
    !EtiquetasDeLibro::abreCapitulo($parrafoLargo)
    && EtiquetasDeLibro::abreCapitulo('Capítulo XX. ' . str_repeat('De la jamás vista ni oída aventura ', 6))
    && !EtiquetasDeLibro::abreCapitulo('Capítulo 3. ' . str_repeat('Es un párrafo entero. ', 30)));
comprobar('en japonés y en chino, «第四回中既將…» es texto, y «第四回» o «第一章始まり», un capítulo',
    !EtiquetasDeLibro::abreCapitulo('第四回中既將薛家母子在榮府內寄居等事略已表明') && !EtiquetasDeLibro::abreCapitulo('第一章では、時計屋の話を少しだけしてから海へ行った。')
    && EtiquetasDeLibro::abreCapitulo('第四回') && EtiquetasDeLibro::abreCapitulo('第一章始まり') && EtiquetasDeLibro::abreCapitulo('第一章　時計屋'));

$texto = static fn (string $t): array => ['clase' => DocumentoATexto::TEXTO, 'texto' => $t];
$conAlmohadilla = Libro::desdeTexto(DocumentoATexto::armar([$texto('Uno.'), $texto('#1 en ventas.'), ['clase' => DocumentoATexto::CAPITULO, 'texto' => 'La carta'], $texto('Dos.')], 'T', '', 'x.docx'));
comprobar('en un Word o un PDF, «#1 en ventas» es texto',
    array_column($conAlmohadilla->pasajes, 'capitulo') === ['Inicio', 'Inicio', 'La carta'] && str_ends_with($conAlmohadilla->pasajes[1]['texto'], '#1 en ventas.'));

$renglon = static fn (string $t, int $y): array => ['texto' => $t, 'x' => 50.0, 'y' => (float) $y, 'hasta' => 300.0, 'alto' => 12.0, 'bloque' => 1];
$paginas = [];
for ($i = 0; $i < 60; $i++) {
    $paginas[] = [$renglon($i % 20 === 0 ? '—No.' : ($i % 2 === 0 ? 'Las horas' : "Página suelta {$i}x"), 50), $renglon('Texto.', 64), $renglon($i < 4 ? str_repeat('i', $i + 1) : "$i", 500)];
}
$quedan = array_count_values(array_column(array_merge(...AdornosDePagina::quitar($paginas)), 'texto'));
comprobar('PDF: un diálogo corto arriba de páginas lejanas se queda; el título en páginas alternas y los números, también en romanos, se van',
    $quedan === ['—No.' => 3, 'Texto.' => 60], (string) json_encode($quedan, JSON_UNESCAPED_UNICODE));

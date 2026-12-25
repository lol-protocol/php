<?php
declare(strict_types=1);

/*
 * Parte de pruebas/ejecutar.php: libros en PDF. Los párrafos y capítulos se prueban con páginas inventadas, sin ningún programa; la
 * lectura entera, con un PDF armado aquí mismo y el pdftotext del sistema (la CI lo instala; si aquí no está, se avisa).
 */

use ChatLibros\Libros\DocumentoATexto;
use ChatLibros\Libros\Libro;
use ChatLibros\Libros\PaginasDePdf;
use ChatLibros\Libros\ParrafosDePdf;

echo "Libros en PDF\n";
$carpetaPdfs = carpeta_temporal('pdfs');

// Cada línea: texto, x, y, dónde termina, alto de la letra y bloque.
$pagina = static fn (array ...$lineas): array => array_map(static fn (array $l): array
    => ['texto' => $l[0], 'x' => (float) $l[1], 'y' => (float) $l[2], 'hasta' => (float) ($l[3] ?? 400), 'alto' => (float) ($l[4] ?? 12), 'bloque' => $l[5] ?? 1], $lineas);
$armado = static fn (array ...$paginas): array => array_map(
    static fn (array $p): string => ($p['clase'] === DocumentoATexto::CAPITULO ? '# ' : '') . $p['texto'], ParrafosDePdf::armar($paginas));

$conSangria = $armado($pagina(['El relojero vivía en el pue-', 50, 100], ['blo desde niño y no salía.', 50, 114], ['—¿Quién llama?', 65, 128, 150], ['—Nadie —dijo Ana.', 65, 142, 170], ['La carta llegó tarde y', 65, 156], ['nadie la leyó.', 50, 170, 130]));
comprobar('PDF: un párrafo empieza con sangría, y la palabra cortada con guion se une',
    $conSangria === ['El relojero vivía en el pueblo desde niño y no salía.', '—¿Quién llama?', '—Nadie —dijo Ana.', 'La carta llegó tarde y nadie la leyó.'], implode(' | ', $conSangria));
$conEspacio = $armado($pagina(['El barco salió del puerto y', 50, 100], ['nadie lo vio.', 50, 114], ['El faro estaba apagado y', 50, 140], ['llovía mucho.', 50, 154, 140], ['Otra tarde volvió el barco', 50, 168]));
comprobar('PDF: sin sangría, también lo separan un espacio más alto y una línea corta que termina en punto',
    $conEspacio === ['El barco salió del puerto y nadie lo vio.', 'El faro estaba apagado y llovía mucho.', 'Otra tarde volvió el barco'], implode(' | ', $conEspacio));
$conTitulo = $armado($pagina(['LA CARTA', 150, 60, 250, 18], ['DE TOMÁS', 150, 82, 250, 18], ['Era de noche y', 50, 120], ['llovía sobre el', 50, 134]), $pagina(['pueblo dormido.', 50, 60, 140], ['Ana leía.', 65, 74, 120]));
comprobar('PDF: la letra más grande es un capítulo (también en dos líneas), y un párrafo sigue en la otra página',
    $conTitulo === ['# LA CARTA DE TOMÁS', 'Era de noche y llovía sobre el pueblo dormido.', 'Ana leía.'], implode(' | ', $conTitulo));
$repetidas = [];
foreach ([1, 2, 3, 4] as $n) {
    $repetidas[] = $pagina(["El relojero · $n", 150, 20, 250], ["Capítulo $n", 50, 60, 120], ["En la hora $n sonó el reloj.", 50, 90], ["Capítulo $n ........ 1$n", 50, 104], ["- $n -", 200, 500, 220]);
}
$sinAdornos = $armado(...$repetidas);
comprobar('PDF: ni los encabezados repetidos, ni los números de página, ni el índice son texto; «Capítulo N» sí se queda',
    array_slice($sinAdornos, 0, 4) === ['Capítulo 1', 'En la hora 1 sonó el reloj.', 'Capítulo 2', 'En la hora 2 sonó el reloj.'] && count($sinAdornos) === 8, implode(' | ', $sinAdornos));
$columnas = $armado($pagina(['El río baja', 50, 100, 200], ['desde la', 50, 114, 200], ['montaña alta', 50, 128, 200], ['hasta el mar.', 230, 100, 380, 12, 2], ['Ana lo mira', 245, 114, 380, 12, 2], ['cada tarde.', 230, 128, 330, 12, 2]));
comprobar('PDF: en dos columnas, un párrafo sigue en la de al lado', $columnas === ['El río baja desde la montaña alta hasta el mar.', 'Ana lo mira cada tarde.'], implode(' | ', $columnas));
comprobar('PDF: una página sin texto no da párrafos', ParrafosDePdf::armar([[], []]) === [] && ParrafosDePdf::armar([]) === []);

file_put_contents("$carpetaPdfs/salida.xml", <<<'XML'
    <head>
    <title>Microsoft Word - tesis.doc</title>
    <meta name="Author" content="Ana &amp; Tomás"/>
    </head>
      <page width="400" height="600">
          <block xMin="50" yMin="50" xMax="300" yMax="66">
            <line xMin="50" yMin="50" xMax="100" yMax="66">
              <word xMin="50" yMin="50" xMax="100" yMax="66">第一回</word>
            </line>
            <line xMin="116" yMin="50" xMax="200" yMax="66">
              <word xMin="116" yMin="50" xMax="150" yMax="66">El</word>
              <word xMin="152" yMin="50" xMax="200" yMax="66">ﬁn</word>
            </line>
            <line xMin="260" yMin="50" xMax="300" yMax="66">
              <word xMin="260" yMin="50" xMax="300" yMax="66">otra</word>
            </line>
          </block>
      </page>
    XML);
$leidas = PaginasDePdf::leer("$carpetaPdfs/salida.xml");
comprobar('PDF: el nombre de un archivo no es el título, y el autor se lee sin códigos', [$leidas->titulo, $leidas->autor] === ['', 'Ana & Tomás']);
comprobar('PDF: un espacio ancho no parte un renglón, otra columna sí, y «ﬁ» son dos letras',
    count($leidas->paginas) === 1 && array_column($leidas->paginas[0], 'texto') === ['第一回 El fin', 'otra'], (string) json_encode($leidas->paginas, JSON_UNESCAPED_UNICODE));

$motivoDelPdf = static function (string $ruta): string {
    try {
        Libro::desdeArchivo($ruta);
        return '';
    } catch (\RuntimeException $e) {
        return $e->getMessage();
    }
};
/** Un PDF de verdad con lo mínimo: cada página es una lista de [x, y desde abajo, tamaño, texto]. */
$pdf = static function (string $nombre, array $paginas, string $datos = '') use ($carpetaPdfs): string {
    $latin = static fn (string $t): string => addcslashes((string) mb_convert_encoding($t, 'Windows-1252', 'UTF-8'), '()\\');
    $objetos = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>'];
    $objetos[4] = '<< ' . mb_convert_encoding($datos, 'Windows-1252', 'UTF-8') . ' >>';
    $hijas = [];
    foreach ($paginas as $i => $lineas) {
        $dibujo = '';
        foreach ($lineas as [$x, $y, $letra, $texto]) {
            $dibujo .= "BT /F1 $letra Tf $x $y Td ({$latin($texto)}) Tj ET\n";
        }
        $id = 5 + $i * 2;
        $hijas[] = "$id 0 R";
        $objetos[$id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 420 600] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . ($id + 1) . ' 0 R >>';
        $objetos[$id + 1] = '<< /Length ' . strlen($dibujo) . " >>\nstream\n{$dibujo}endstream";
    }
    $objetos[2] = '<< /Type /Pages /Kids [' . implode(' ', $hijas) . '] /Count ' . count($hijas) . ' >>';
    ksort($objetos);
    $cuerpo = "%PDF-1.4\n";
    $tabla = "0000000000 65535 f \n";
    foreach ($objetos as $id => $objeto) {
        $tabla .= sprintf("%010d 00000 n \n", strlen($cuerpo));
        $cuerpo .= "$id 0 obj\n$objeto\nendobj\n";
    }
    $total = count($objetos) + 1;
    file_put_contents("$carpetaPdfs/$nombre", "{$cuerpo}xref\n0 $total\n{$tabla}trailer\n<< /Size $total /Root 1 0 R /Info 4 0 R >>\nstartxref\n" . strlen($cuerpo) . "\n%%EOF\n");
    return "$carpetaPdfs/$nombre";
};

$antesPdf = getenv('PDFTOTEXT');
$novelaPdf = $pdf('-novela.pdf', [
    [[50, 500, 20, 'La carta'], [50, 460, 12, 'El relojero guardó la carta en el cajón de la'], [50, 446, 12, 'cocina y no dijo nada a nadie en la casa.'], [65, 432, 12, 'Ana la encontró en primavera, cuando ya no im-']],
    [[50, 500, 12, 'portaba.'], [50, 440, 20, 'El faro'], [50, 400, 12, 'El faro se apagó una noche de tormenta.']],
], '/Title (Las horas de Tomás) /Author (Elena Varela)');
putenv('PDFTOTEXT=/no/existe/pdftotext');
comprobar('PDF: si falta el programa, se dice cuál es y cómo se instala', str_contains($motivoDelPdf($pdf('sin-programa.pdf', [[[50, 500, 12, 'Hola.']]])), 'apt install poppler-utils'));
putenv($antesPdf === false ? 'PDFTOTEXT' : "PDFTOTEXT=$antesPdf");

if (str_contains($motivoDelPdf($novelaPdf), 'poppler-utils')) {
    // En la CI está siempre: ahí, que falte es un error.
    echo "  (sin pdftotext no se prueba la lectura entera de un PDF: sudo apt install poppler-utils)\n";
    comprobar('PDF: la CI trae pdftotext', getenv('CI') === false);
} else {
    $leido = Libro::desdeArchivo($novelaPdf);
    comprobar('PDF: título, autor, capítulos y párrafos de un PDF de verdad, aunque su nombre empiece por «-»',
        [$leido->titulo, $leido->autor] === ['Las horas de Tomás', 'Elena Varela'] && array_map(static fn (array $p): string => "{$p['capitulo']}: {$p['texto']}", $leido->pasajes) === [
            'La carta: El relojero guardó la carta en el cajón de la cocina y no dijo nada a nadie en la casa.',
            'La carta: Ana la encontró en primavera, cuando ya no importaba.',
            'El faro: El faro se apagó una noche de tormenta.',
        ], (string) json_encode($leido->pasajes, JSON_UNESCAPED_UNICODE));
    putenv('PDFTOTEXT=/no/existe/pdftotext');
    comprobar('PDF: la segunda vez sale de la copia, sin llamar al programa', Libro::desdeArchivo($novelaPdf)->pasajes === $leido->pasajes);
    putenv($antesPdf === false ? 'PDFTOTEXT' : "PDFTOTEXT=$antesPdf");
    comprobar('PDF: sin título, el nombre del archivo', Libro::desdeArchivo($pdf('mi_novela.pdf', [[[50, 500, 12, 'El barco salió.']]]))->titulo === 'Mi novela');
    file_put_contents("$carpetaPdfs/roto.pdf", 'no es un PDF');
    comprobar('PDF: uno escaneado, uno roto y uno que no está dicen qué pasa',
        str_contains($motivoDelPdf($pdf('fotos.pdf', [[]])), 'escaneado') && str_contains($motivoDelPdf("$carpetaPdfs/roto.pdf"), 'No se pudo abrir')
        && str_contains($motivoDelPdf("$carpetaPdfs/no-esta.pdf"), 'No se pudo leer'));
}

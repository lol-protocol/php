<?php
declare(strict_types=1);

/*
 * Mide cuánto acierta la búsqueda con libros reales (no con el cuento inventado de datos/estaticos/ejemplos/).
 *
 *   php bin/medir.php libro.txt preguntas.tsv [libro2.txt preguntas2.tsv …] [--modo=parrafos|largo|auto] [--detalle]
 *
 * Cada archivo de preguntas tiene una por línea: «pregunta<TAB>clave|clave|…». Las claves son palabras (o frases cortas)
 * que solo aparecen en el pasaje que responde, y de ellas sale la respuesta correcta: los capítulos en que aparece
 * alguna clave. Una pregunta es VÁLIDA si esos capítulos son 1, 2 o 3 (más es que la clave no distingue: no mide nada)
 * y se descarta, avisando, si no aparece en el libro o en más de 3 capítulos. Cuenta, para las válidas:
 *
 *   capítulo 1°  el primer resultado es de uno de los capítulos correctos
 *   capítulo 3°  alguno de los tres primeros resultados lo es
 *   clave        el primer resultado trae una clave en su texto (es decir, el pasaje es el que responde)
 *
 * Una línea sin clave («pregunta<TAB>») es una pregunta que el libro NO responde (las arma bin/generar-preguntas.php con
 * --fuera): se cuenta aparte, y acierta si el chat no cita nada. Las preguntas se pueden escribir a mano o generar con
 * bin/generar-preguntas.php, que da miles de ellas.
 *
 * --modo=auto (por defecto) usa lo que usaría el chat para ese libro (AjustesDeBusqueda::paraLibro); parrafos y largo lo fuerzan,
 * para comparar. Los libros se preparan con bin/preparar-gutenberg.php; no se suben al repositorio.
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Chat\Conversador;
use ChatLibros\Consola\Consola;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\CarpetaDeLibros;
use ChatLibros\Libros\Libro;
use ChatLibros\Medicion\Aciertos;
use ChatLibros\Rutas;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;


/**
 * @param list<string> $argv los argumentos de la línea de comandos
 * @return array{0:list<string>, 1:string, 2:bool} los pares libro/preguntas, el modo y si se pide el detalle
 */
function leerArgumentos(array $argv): array
{
    $archivos = [];
    $modo = 'auto';
    $detalle = false;
    foreach (array_slice($argv, 1) as $a) {
        if (str_starts_with($a, '--modo=')) {
            $modo = substr($a, strlen('--modo='));
        } elseif ($a === '--detalle') {
            $detalle = true;
        } else {
            $archivos[] = $a;
        }
    }
    if (!in_array($modo, ['auto', 'parrafos', 'largo'], true) || $archivos === [] || count($archivos) % 2 !== 0) {
        Consola::fallar('uso: php bin/medir.php libro.txt preguntas.tsv [libro2.txt preguntas2.tsv …] [--modo=auto|parrafos|largo] [--detalle]', 2);
    }
    return [$archivos, $modo, $detalle];
}




[$archivos, $modo, $detalle] = leerArgumentos($argv);
$filas = [];
for ($i = 0; $i < count($archivos); $i += 2) {
    try {
        $libro = Libro::desdeArchivo($archivos[$i]);
    } catch (\RuntimeException $e) {
        Consola::fallar($e->getMessage());
    }
    $idioma = Idioma::cargar($libro->idioma);
    $ajustes = match ($modo) {
        'parrafos' => AjustesDeBusqueda::parrafos(),
        'largo' => AjustesDeBusqueda::largo($idioma->escritura === 'cjk'),
        default => AjustesDeBusqueda::paraLibro($libro),
    };
    $textoPreguntas = Normalizador::leer($archivos[$i + 1]);
    if ($textoPreguntas === null) {
        Consola::fallar('No se pudo leer el archivo de preguntas: ' . $archivos[$i + 1]);
    }
    $t0 = hrtime(true);
    $sinonimos = Biblioteca::sinonimosDeRuta(Rutas::raiz(), $archivos[$i], $libro);
    $conversador = new Conversador($libro, $sinonimos, $ajustes);
    $msIndice = (hrtime(true) - $t0) / 1e6;
    $nombre = CarpetaDeLibros::sinExtension(basename($archivos[$i]));
    $capitulosDelLibro = count(array_unique(array_column($libro->pasajes, 'capitulo')));

    $validas = $descartadas = $cap1 = $cap3 = $conClave = $sinRespuesta = $callan = 0;
    $msPreguntas = 0.0;
    foreach (Lineas::utiles($textoPreguntas) as $linea) {
        [$pregunta, $claves] = array_pad(explode("\t", $linea, 2), 2, '');
        $claves = array_values(array_filter(array_map('trim', explode('|', $claves)), static fn (string $c): bool => $c !== ''));
        if ($claves === []) {
            $sinRespuesta++;
            $callan += (int) ($conversador->pasajesPara($pregunta, 3) === []);
            continue;
        }
        $correctos = Aciertos::capitulosCorrectos($libro, $claves, $idioma);
        if ($correctos === [] || count($correctos) > Aciertos::MAX_CAPITULOS_CORRECTOS) {
            $descartadas++;
            fwrite(STDERR, "  descartada ($nombre): " . count($correctos) . " capítulos con la clave — $pregunta\n");
            continue;
        }
        $validas++;
        $t0 = hrtime(true);
        $resultados = $conversador->pasajesPara($pregunta, 3);
        $msPreguntas += (hrtime(true) - $t0) / 1e6;
        $primero = $resultados[0] ?? null;
        $ok1 = $primero !== null && in_array($primero['capitulo'], $correctos, true);
        $ok3 = array_intersect(array_column($resultados, 'capitulo'), $correctos) !== [];
        $okClave = false;
        if ($primero !== null) {
            $t = Aciertos::plano($primero['texto'], $idioma);
            foreach ($claves as $clave) {
                $okClave = $okClave || Aciertos::contiene($t, $clave, $idioma);
            }
        }
        $cap1 += (int) $ok1;
        $cap3 += (int) $ok3;
        $conClave += (int) $okClave;
        if ($detalle && !$ok1) {
            echo "  falla ($nombre): $pregunta → " . ($primero['capitulo'] ?? '(nada)') . ' (correcto: ' . implode(' / ', $correctos) . ")\n";
        }
    }
    $filas[] = [
        'libro' => $nombre, 'idioma' => $libro->idioma, 'pasajes' => count($libro->pasajes), 'capitulos' => $capitulosDelLibro,
        'modo' => $ajustes->dosPasos ? 'largo' : 'párrafos', 'validas' => $validas, 'descartadas' => $descartadas,
        'cap1' => $cap1, 'cap3' => $cap3, 'clave' => $conClave, 'sinRespuesta' => $sinRespuesta, 'callan' => $callan,
        'msIndice' => $msIndice, 'msPregunta' => $validas > 0 ? $msPreguntas / $validas : 0.0,
    ];
}

printf("%-16s %-3s %7s %5s %-8s %6s %5s %7s %7s %7s %9s %8s\n", 'libro', 'id.', 'pasajes', 'cap.', 'modo', 'válid.', 'desc.', 'cap 1°', 'cap 3°', 'clave', 'índice ms', 'preg. ms');
$total = ['validas' => 0, 'cap1' => 0, 'cap3' => 0, 'clave' => 0, 'sinRespuesta' => 0, 'callan' => 0];
foreach ($filas as $f) {
    $pct = static fn (int $n, int $d): string => $d > 0 ? sprintf('%d/%d', $n, $d) : '-';
    printf(
        "%-16s %-3s %7d %5d %-8s %6d %5d %7s %7s %7s %9.0f %8.1f\n",
        $f['libro'], $f['idioma'], $f['pasajes'], $f['capitulos'], $f['modo'], $f['validas'], $f['descartadas'],
        $pct($f['cap1'], $f['validas']), $pct($f['cap3'], $f['validas']), $pct($f['clave'], $f['validas']), $f['msIndice'], $f['msPregunta'],
    );
    foreach (['validas', 'cap1', 'cap3', 'clave', 'sinRespuesta', 'callan'] as $k) {
        $total[$k] += $f[$k];
    }
}
if ($total['validas'] > 0) {
    printf(
        "\nEn total, %d preguntas válidas: capítulo 1° %d (%.0f %%), capítulo 3° %d (%.0f %%), clave en el primer pasaje %d (%.0f %%).\n",
        $total['validas'], $total['cap1'], 100 * $total['cap1'] / $total['validas'], $total['cap3'], 100 * $total['cap3'] / $total['validas'],
        $total['clave'], 100 * $total['clave'] / $total['validas'],
    );
}
if ($total['sinRespuesta'] > 0) {
    printf(
        "Preguntas que el libro no responde: el chat calla en %d de %d (%.0f %%).\n",
        $total['callan'], $total['sinRespuesta'], 100 * $total['callan'] / $total['sinRespuesta'],
    );
}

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
 * --modo=auto (por defecto) usa lo que usaría el chat para ese libro (AjustesDeBusqueda::paraLibro); parrafos y largo lo fuerzan,
 * para comparar. Los libros se preparan con bin/preparar-gutenberg.php; no se suben al repositorio.
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Busqueda\AjustesDeBusqueda;
use ChatLibros\Chat\Conversador;
use ChatLibros\Libros\Biblioteca;
use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;
use ChatLibros\Texto\Lineas;
use ChatLibros\Texto\Normalizador;

const MAX_CAPITULOS_CORRECTOS = 3;

/** @return array{0:list<string>, 1:string, 2:bool} los pares libro/preguntas, el modo y si se pide el detalle */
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
        fwrite(STDERR, "uso: php bin/medir.php libro.txt preguntas.tsv [libro2.txt preguntas2.tsv …] [--modo=auto|parrafos|largo] [--detalle]\n");
        exit(2);
    }
    return [$archivos, $modo, $detalle];
}

/** El texto plegado y rodeado de espacios, para buscar palabras enteras (en chino y japonés, para buscar la secuencia). */
function plano(string $texto, Idioma $idioma): string
{
    $plegado = Normalizador::texto($texto);
    return $idioma->escritura === 'cjk'
        ? (string) preg_replace('/\s+/u', '', $plegado)
        : ' ' . trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $plegado)) . ' ';
}

function contiene(string $textoPlano, string $clave, Idioma $idioma): bool
{
    $c = plano($clave, $idioma);
    return trim($c) !== '' && str_contains($textoPlano, $c);
}

/**
 * @param list<string> $claves
 * @return list<string> los capítulos del libro en que aparece alguna de las claves
 */
function capitulosCorrectos(Libro $libro, array $claves, Idioma $idioma): array
{
    $capitulos = [];
    foreach ($libro->pasajes as $pasaje) {
        $t = plano($pasaje['texto'], $idioma);
        foreach ($claves as $clave) {
            if (contiene($t, $clave, $idioma)) {
                $capitulos[$pasaje['capitulo']] = true;
                break;
            }
        }
    }
    return array_keys($capitulos);
}

[$archivos, $modo, $detalle] = leerArgumentos($argv);
$filas = [];
for ($i = 0; $i < count($archivos); $i += 2) {
    $libro = Libro::desdeArchivo($archivos[$i]);
    $idioma = Idioma::cargar($libro->idioma);
    $ajustes = match ($modo) {
        'parrafos' => AjustesDeBusqueda::parrafos(),
        'largo' => AjustesDeBusqueda::largo($idioma->escritura === 'cjk'),
        default => AjustesDeBusqueda::paraLibro($libro),
    };
    $t0 = hrtime(true);
    $sinonimos = Biblioteca::sinonimosDeRuta(dirname(__DIR__), $archivos[$i], $libro);
    $conversador = new Conversador($libro, $sinonimos, $ajustes);
    $msIndice = (hrtime(true) - $t0) / 1e6;
    $nombre = basename($archivos[$i], '.txt');
    $capitulosDelLibro = count(array_unique(array_column($libro->pasajes, 'capitulo')));

    $validas = $descartadas = $cap1 = $cap3 = $conClave = 0;
    $msPreguntas = 0.0;
    foreach (Lineas::utiles((string) file_get_contents($archivos[$i + 1])) as $linea) {
        [$pregunta, $claves] = array_pad(explode("\t", $linea, 2), 2, '');
        $claves = array_values(array_filter(array_map('trim', explode('|', $claves)), static fn (string $c): bool => $c !== ''));
        $correctos = capitulosCorrectos($libro, $claves, $idioma);
        if ($claves === [] || $correctos === [] || count($correctos) > MAX_CAPITULOS_CORRECTOS) {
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
            $t = plano($primero['texto'], $idioma);
            foreach ($claves as $clave) {
                $okClave = $okClave || contiene($t, $clave, $idioma);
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
        'cap1' => $cap1, 'cap3' => $cap3, 'clave' => $conClave,
        'msIndice' => $msIndice, 'msPregunta' => $validas > 0 ? $msPreguntas / $validas : 0.0,
    ];
}

printf("%-16s %-3s %7s %5s %-8s %6s %5s %7s %7s %7s %9s %8s\n", 'libro', 'id.', 'pasajes', 'cap.', 'modo', 'válid.', 'desc.', 'cap 1°', 'cap 3°', 'clave', 'índice ms', 'preg. ms');
$total = ['validas' => 0, 'cap1' => 0, 'cap3' => 0, 'clave' => 0];
foreach ($filas as $f) {
    $pct = static fn (int $n, int $d): string => $d > 0 ? sprintf('%d/%d', $n, $d) : '-';
    printf(
        "%-16s %-3s %7d %5d %-8s %6d %5d %7s %7s %7s %9.0f %8.1f\n",
        $f['libro'], $f['idioma'], $f['pasajes'], $f['capitulos'], $f['modo'], $f['validas'], $f['descartadas'],
        $pct($f['cap1'], $f['validas']), $pct($f['cap3'], $f['validas']), $pct($f['clave'], $f['validas']), $f['msIndice'], $f['msPregunta'],
    );
    foreach (['validas', 'cap1', 'cap3', 'clave'] as $k) {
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

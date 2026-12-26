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
use ChatLibros\Medicion\Medidor;
use ChatLibros\Rutas;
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
    foreach (array_slice($argv, 1) as $argumento) {
        if (str_starts_with($argumento, '--modo=')) {
            $modo = substr($argumento, strlen('--modo='));
        } elseif ($argumento === '--detalle') {
            $detalle = true;
        } else {
            $archivos[] = $argumento;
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
    $libro = Consola::intentar(static fn (): Libro => Libro::desdeArchivo($archivos[$i]));
    $ajustes = match ($modo) {
        'parrafos' => AjustesDeBusqueda::parrafos(),
        'largo' => AjustesDeBusqueda::largo($libro->perfil()->esCjk()),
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

    $cuenta = Medidor::medir(
        $conversador,
        Lineas::utiles($textoPreguntas),
        static fn (string $pregunta, int $capitulos) => fwrite(STDERR, "  descartada ($nombre): $capitulos capítulos con la clave — $pregunta\n"),
        static function (string $pregunta, ?string $citado, array $correctos) use ($detalle, $nombre): void {
            if ($detalle) {
                echo "  falla ($nombre): $pregunta → " . ($citado ?? '(nada)') . ' (correcto: ' . implode(' / ', $correctos) . ")\n";
            }
        },
    );
    $filas[] = [
        'libro' => $nombre, 'idioma' => $libro->idioma, 'pasajes' => count($libro->pasajes), 'capitulos' => $capitulosDelLibro,
        'modo' => $ajustes->dosPasos ? 'largo' : 'párrafos', 'msIndice' => $msIndice,
    ] + $cuenta;
}

printf("%-16s %-3s %7s %5s %-8s %6s %5s %7s %7s %7s %9s %8s\n", 'libro', 'id.', 'pasajes', 'cap.', 'modo', 'válid.', 'desc.', 'cap 1°', 'cap 3°', 'clave', 'índice ms', 'preg. ms');
foreach ($filas as $fila) {
    $pct = static fn (int $n, int $d): string => $d > 0 ? sprintf('%d/%d', $n, $d) : '-';
    printf(
        "%-16s %-3s %7d %5d %-8s %6d %5d %7s %7s %7s %9.0f %8.1f\n",
        $fila['libro'], $fila['idioma'], $fila['pasajes'], $fila['capitulos'], $fila['modo'], $fila['validas'], $fila['descartadas'],
        $pct($fila['cap1'], $fila['validas']), $pct($fila['cap3'], $fila['validas']), $pct($fila['clave'], $fila['validas']), $fila['msIndice'], $fila['msPregunta'],
    );
}
$total = [];
foreach (['validas', 'cap1', 'cap3', 'clave', 'sinRespuesta', 'callan'] as $k) {
    $total[$k] = array_sum(array_column($filas, $k));
}
$conPorcentaje = static fn (string $k): string => sprintf('%d (%.0f %%)', $total[$k], 100 * $total[$k] / $total['validas']);
if ($total['validas'] > 0) {
    printf(
        "\nEn total, %d preguntas válidas: capítulo 1° %s, capítulo 3° %s, clave en el primer pasaje %s.\n",
        $total['validas'], $conPorcentaje('cap1'), $conPorcentaje('cap3'), $conPorcentaje('clave'),
    );
}
if ($total['sinRespuesta'] > 0) {
    printf(
        "Preguntas que el libro no responde: el chat calla en %d de %d (%.0f %%).\n",
        $total['callan'], $total['sinRespuesta'], 100 * $total['callan'] / $total['sinRespuesta'],
    );
}

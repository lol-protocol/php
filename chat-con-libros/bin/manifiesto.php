<?php
declare(strict_types=1);

/*
 * Genera o comprueba manifiesto.tsv, el inventario de lo que hay en esta carpeta, un renglón por archivo
 * (y uno por carpeta): qué hace, su lenguaje y versión mínima, sus líneas, su calidad y sus banderas.
 *
 *   php bin/manifiesto.php               escribe manifiesto.tsv
 *   php bin/manifiesto.php --comprobar   sale con 1 si lo guardado no coincide con lo que hay (la CI lo corre)
 *
 * Todo sale de los archivos salvo la columna «descripcion», que se escribe a mano: se conserva al regenerar, y un
 * archivo nuevo entra con la primera frase de su comentario de cabecera (se puede retocar). Las columnas, las
 * banderas y la nota de calidad están explicadas en README.md («Manifiesto»).
 */

require __DIR__ . '/../src/cargar.php';

use ChatLibros\Consola\Consola;
use ChatLibros\Texto\Lineas;

/** Lo que declara composer.json («php»: «>=8.1») y lo que prueba la CI (8.1, 8.3 y 8.4): ningún archivo de PHP baja de ahí. */
const PISO_PHP = '8.1';

const COLUMNAS = [
    'ruta', 'emoji', 'tipo', 'nombre', 'descripcion', 'lenguaje', 'version_minima', 'lineas', 'loc', 'comentarios',
    'bytes', 'calidad', 'puntaje', 'tiene_comentarios', 'datos_en_duro', 'deprecated', 'usa_red', 'lee_archivos',
    'probado', 'contiene_emoji', 'pendientes', 'linea_mas_larga', 'marcas',
];

/** @return list<string> los archivos que git sigue en esta carpeta, con ruta relativa a ella, sin el manifiesto mismo */
function archivos(string $raiz): array
{
    $salida = shell_exec('cd ' . escapeshellarg($raiz) . ' && git ls-files -z 2>/dev/null');
    if (!is_string($salida) || $salida === '') {
        Consola::fallar('No pude listar los archivos con git ls-files.');
    }
    $lista = array_values(array_filter(explode("\0", $salida), static fn (string $r): bool => $r !== '' && $r !== 'manifiesto.tsv'));
    sort($lista, SORT_STRING);
    return $lista;
}

function tipoDe(string $ruta): string
{
    $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
    return match (true) {
        str_starts_with($ruta, '_Garbage/') && !in_array($ext, ['php'], true) => 'archivo',
        str_starts_with($ruta, 'pruebas/') && in_array($ext, ['php'], true),
        str_starts_with($ruta, 'java/pruebas/') => 'prueba',
        str_starts_with($ruta, 'datos/estaticos/ejemplos/') => 'ejemplo',
        str_starts_with($ruta, 'docs/'), $ext === 'mmd' => 'diagrama',
        str_starts_with($ruta, 'web/') => 'web',
        $ext === 'md' => 'documento',
        in_array($ext, ['tsv', 'json', 'txt'], true) => 'dato',
        in_array($ext, ['php', 'java', 'js'], true) => 'codigo',
        default => 'configuracion',
    };
}

function lenguajeDe(string $ruta): string
{
    return match (strtolower(pathinfo($ruta, PATHINFO_EXTENSION))) {
        'php' => 'PHP', 'java' => 'Java', 'js' => 'JavaScript', 'html' => 'HTML', 'css' => 'CSS', 'mmd' => 'Mermaid',
        'tsv' => 'TSV', 'json' => 'JSON', 'txt' => 'texto', 'md' => 'Markdown', default => 'texto',
    };
}

function emojiDe(string $ruta, string $tipo): string
{
    return match (true) {
        $tipo === 'prueba' => '🧪',
        $tipo === 'ejemplo' => '📖',
        $tipo === 'diagrama' => '🧭',
        $tipo === 'web' => '🌐',
        $tipo === 'documento' => '📝',
        $tipo === 'dato' => '🗂️',
        $tipo === 'configuracion' => '⚙️',
        $tipo === 'archivo' => '🚧',
        str_ends_with($ruta, '.java') => '☕',
        str_starts_with($ruta, 'bin/') => '🛠️',
        default => '🐘',
    };
}

/** El mínimo de PHP, de Java o de JavaScript que pide el archivo, por lo que usa; «-» si no es código. */
function versionMinima(string $ruta, string $texto): string
{
    $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
    if ($ext === 'php') {
        $reglas = [
            '8.3' => '/\bconst\s+(?:string|int|float|bool|array)\s+[A-Z_]+\s*=|#\[\\\\?Override\]|\bjson_validate\(|\bmb_str_pad\(/',
            '8.2' => '/\breadonly\s+class\b/',
            '8.1' => '/\breadonly\s+(?:[?\w\\\\]+\s+)?\$|\benum\s+[A-Z]|:\s*never\b|\(\.\.\.\)|\barray_is_list\(/',
            '8.0' => '/\bmatch\s*\(|\bstr_(?:contains|starts_with|ends_with)\(|\?->|:\s*\??mixed\b|#\[|\?\?\s*throw\b'
                . '|\(\s*(?:private|public|protected)\s+(?:readonly\s+)?[?\w\\\\]+\s+\$/',
            '7.4' => '/\bfn\s*\(|\?\?=/',
        ];
        foreach ($reglas as $version => $patron) {
            if (preg_match($patron, $texto) === 1) {
                return version_compare((string) $version, PISO_PHP, '>') ? (string) $version : PISO_PHP;
            }
        }
        return PISO_PHP;
    }
    if ($ext === 'java') {
        $reglas = [
            '21' => '/\bcase\s+[A-Z]\w*\s+\w+\s*->|\bSequencedCollection\b|\.reversed\(\)/',
            '17' => '/\bsealed\s+(?:class|interface)\b|\bpermits\b/',
            '16' => '/\brecord\s+[A-Z]\w*\s*\(|\binstanceof\s+[A-Z][\w.<>?]*\s+[a-z]\w*\b|\.toList\(\)|\bStream\.mapMulti\(/',
            '15' => '/"""|\.formatted\(|\.stripIndent\(/',
            '14' => '/\bswitch\s*\([^)]*\)\s*\{[^}]*->|\bcase\s+[^:\n]+->|\byield\b/',
            '11' => '/\.isBlank\(|\.strip\(\)|\.stripLeading\(|\.stripTrailing\(|\.lines\(\)|\.repeat\(|Files\.(?:readString|writeString)\(|\bvar\s+\w+\s*->|\bPath\.of\(/',
            '10' => '/\bvar\s+\w+\s*=|\.toUnmodifiable\w+\(|\.orElseThrow\(\)/',
            '9' => '/\b(?:List|Map|Set)\.(?:of|ofEntries|copyOf)\(|\.takeWhile\(|\.dropWhile\(|\.readAllBytes\(\)|\.transferTo\(/',
            '8' => '/->|::|\bOptional\b|\bStream\b|java\.time\./',
        ];
        foreach ($reglas as $version => $patron) {
            if (preg_match($patron, $texto) === 1) {
                return (string) $version;
            }
        }
        return '7';
    }
    if ($ext === 'js') {
        return preg_match('/\?\.|\?\?|\bimport\s|\bexport\s/', $texto) === 1 ? 'ES2020' : 'ES2015';
    }
    return '-';
}

/** Cuántas líneas son solo comentario, según el lenguaje. */
function esComentario(string $linea, string $ext): bool
{
    $t = ltrim($linea);
    return match ($ext) {
        'php', 'java', 'js', 'css' => $t !== '' && ($t[0] === '*' || str_starts_with($t, '//') || str_starts_with($t, '/*')
            || ($ext === 'php' && $t[0] === '#' && !str_starts_with($t, '#['))),
        'mmd' => str_starts_with($t, '%%'),
        'html' => str_starts_with($t, '<!--'),
        'tsv', 'gitignore' => str_starts_with($t, '#'),
        default => false,
    };
}

/** Todo el código de las pruebas (PHP y Java) junto, para ver qué clases nombran. */
function textoDePruebas(string $raiz): string
{
    static $texto = [];
    $texto[$raiz] ??= implode("\n", array_map(
        static fn (string $f): string => (string) @file_get_contents($f),
        array_merge(["{$raiz}/pruebas/ejecutar.php"], glob("{$raiz}/pruebas/secciones/*.php") ?: [], glob("{$raiz}/java/pruebas/chatlibros/*.java") ?: []),
    ));
    return $texto[$raiz];
}

/**
 * @param array<string,string> $descripciones ruta → descripción guardada
 * @return array<string,mixed>
 */
function analiza(string $raiz, string $ruta, array $descripciones): array
{
    $bytes = (string) file_get_contents("{$raiz}/{$ruta}");
    $texto = $bytes;
    $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
    $tipo = tipoDe($ruta);
    $esCodigo = in_array($ext, ['php', 'java', 'js'], true);
    $lineas = $texto === '' ? [] : Lineas::de(str_ends_with($texto, "\n") ? substr($texto, 0, -1) : $texto);
    $total = count($lineas);
    $comentarios = 0;
    $loc = 0;
    $larga = 0;
    $datos = 0;
    $enComentarios = '';
    foreach ($lineas as $l) {
        $larga = max($larga, mb_strlen($l));
        if (trim($l) === '') {
            continue;
        }
        if (esComentario($l, $ext)) {
            $comentarios++;
            $enComentarios .= $l . "\n";
            continue;
        }
        $loc++;
        if ($esCodigo && preg_match('/^\s*(?:[\'"][^\'"]+[\'"]\s*(?:=>|:)|["\'][^"\']{1,40}["\'],\s*(?:["\'][^"\']{1,40}["\'],?\s*){2,}$)/', $l) === 1) {
            $datos++;
        }
    }
    // Las banderas de código miran los comentarios (pendientes y código marcado como obsoleto) o el código sin sus textos entre comillas,
    // para que un patrón escrito en una cadena no cuente como si el archivo lo hiciera.
    $sinCadenas = (string) preg_replace('/\'(?:[^\'\\\\\n]|\\\\.)*\'|"(?:[^"\\\\\n]|\\\\.)*"/', "''", $texto);
    $pendientes = $esCodigo ? preg_match_all('/\b(?:TODO|FIXME|XXX|HACK)\b/', $enComentarios) : 0;
    $deprecated = $esCodigo && str_contains($enComentarios, '@deprecated');
    $usaRed = $esCodigo && preg_match('/\bcurl_\w+\(|fsockopen\(|java\.net\.http|HttpURLConnection|\bfetch\(|XMLHttpRequest|stream_context_create/', $sinCadenas) === 1;
    $leeArchivos = $esCodigo && preg_match(
        '/\b(?:file_get_contents|fopen|is_file|file|glob|scandir)\(|ZipArchive|Files\.(?:read|lines|newBuffered)|DirectoryIterator/',
        $sinCadenas,
    ) === 1;
    $conComentarios = $esCodigo ? $comentarios > 0 : null;

    $probado = '-';
    if (($tipo === 'codigo') && !str_starts_with($ruta, 'bin/') && !str_starts_with($ruta, '_Garbage/') && !str_starts_with($ruta, 'web/')) {
        $clase = pathinfo($ruta, PATHINFO_FILENAME);
        $pruebas = textoDePruebas($raiz);
        $probado = preg_match('/\b' . preg_quote($clase, '/') . '\b/', $pruebas) === 1 ? 'si' : 'no';
        if ($clase === 'cargar') {
            $probado = 'si';
        }
    }

    [$calidad, $puntaje] = calidad($ruta, $ext, $tipo, $bytes, $texto, $lineas, $loc, $larga, (int) $pendientes, $probado);
    $emojiEnTexto = preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}\x{2B55}\x{FE0F}]/u', $texto) === 1;

    $fila = [
        'ruta' => $ruta,
        'emoji' => emojiDe($ruta, $tipo),
        'tipo' => $tipo,
        'nombre' => basename($ruta),
        'descripcion' => $descripciones[$ruta] ?? primeraFrase($ext, $texto),
        'lenguaje' => lenguajeDe($ruta),
        'version_minima' => versionMinima($ruta, $texto),
        'lineas' => $total,
        'loc' => $loc,
        'comentarios' => $comentarios,
        'bytes' => strlen($bytes),
        'calidad' => $calidad,
        'puntaje' => $puntaje,
        'tiene_comentarios' => $conComentarios === null ? '-' : ($conComentarios ? 'si' : 'no'),
        'datos_en_duro' => $esCodigo ? ($datos >= 8 ? 'si' : 'no') : '-',
        'deprecated' => $esCodigo ? ($deprecated ? 'si' : 'no') : '-',
        'usa_red' => $esCodigo ? ($usaRed ? 'si' : 'no') : '-',
        'lee_archivos' => $esCodigo ? ($leeArchivos ? 'si' : 'no') : '-',
        'probado' => $probado,
        'contiene_emoji' => $emojiEnTexto ? 'si' : 'no',
        'pendientes' => $esCodigo ? (string) $pendientes : '-',
        'linea_mas_larga' => $larga,
    ];
    $fila['marcas'] = marcas($fila);
    return $fila;
}

/**
 * Nota de 0 a 100 y letra (A ≥ 90, B ≥ 75, C ≥ 60, D). El código se mide por seis cosas y los demás archivos
 * por sus propias comprobaciones de forma; ver README.md («Manifiesto»).
 *
 * @param list<string> $lineas
 * @return array{string,int}
 */
function calidad(string $ruta, string $ext, string $tipo, string $bytes, string $texto, array $lineas, int $loc, int $larga, int $pendientes, string $probado): array
{
    if (in_array($ext, ['php', 'java', 'js'], true)) {
        $p = 0;
        $cabecera = implode("\n", array_slice($lineas, 0, 25));
        $p += preg_match('~/\*|^\s*//~m', $cabecera) === 1
            || preg_match('~/\*\*[^/]*\*/\s*(?:#\[[^\]]*\]\s*)*(?:public |final |abstract |readonly )*(?:class|interface|enum|record)\b~s', $texto) === 1 ? 20 : 0;
        $p += match ($ext) {
            'php' => str_contains($texto, 'declare(strict_types=1);') ? 15 : 0,
            'java' => preg_match('/\b(?:final\s+class|record|interface|enum)\b/', $texto) === 1 ? 15 : 0,
            default => preg_match('/\bvar\s/', $texto) === 1 ? 0 : 15,
        };
        $p += $pendientes === 0 ? 10 : 0;
        $p += $larga <= 140 ? 15 : ($larga <= 200 ? 7 : 0);
        $p += $loc <= 400 ? 20 : ($loc <= 600 ? 10 : 0);
        $p += $probado === 'no' ? 0 : 20;
        return [letra($p), $p];
    }
    $p = 100;
    $p -= $bytes !== '' && !str_ends_with($bytes, "\n") ? 25 : 0;
    $p -= str_contains($bytes, "\r") ? 25 : 0;
    $p -= str_starts_with($bytes, "\xEF\xBB\xBF") ? 25 : 0;
    $p -= !mb_check_encoding($bytes, 'UTF-8') ? 25 : 0;
    if ($ext === 'json') {
        $p -= json_decode($texto) === null ? 50 : 0;
    }
    if ($ext === 'mmd') {
        $p -= preg_match('/^\s*(?:%%.*\n|---[\s\S]*?---\n)*\s*(?:flowchart|graph|sequenceDiagram|classDiagram|stateDiagram|erDiagram|C4Context)/', $texto) === 1 ? 0 : 50;
    }
    foreach ($lineas as $l) {
        if (preg_match('/[ \t]+$/', $l) === 1 && !in_array($ext, ['md', 'txt'], true)) {
            $p -= 10;
            break;
        }
    }
    $p = max(0, $p);
    return [letra($p), $p];
}

function letra(int $puntaje): string
{
    return $puntaje >= 90 ? 'A' : ($puntaje >= 75 ? 'B' : ($puntaje >= 60 ? 'C' : 'D'));
}

/** @param array<string,mixed> $f */
function marcas(array $f): string
{
    $m = '';
    $m .= $f['calidad'] === 'A' ? '🏆' : ($f['calidad'] === 'D' ? '🩹' : '');
    $m .= $f['tiene_comentarios'] === 'si' ? '💬' : ($f['tiene_comentarios'] === 'no' ? '🔇' : '');
    $m .= $f['datos_en_duro'] === 'si' ? '🗃️' : '';
    $m .= $f['deprecated'] === 'si' ? '⚠️' : '';
    $m .= $f['usa_red'] === 'si' ? '🔌' : '';
    $m .= $f['lee_archivos'] === 'si' ? '📂' : '';
    $m .= $f['probado'] === 'si' ? '🧪' : ($f['probado'] === 'no' ? '🚫' : '');
    $m .= $f['contiene_emoji'] === 'si' ? '😀' : '';
    $m .= $f['pendientes'] !== '-' && $f['pendientes'] !== '0' ? '📌' : '';
    return $m;
}

/** La primera frase del comentario de cabecera del archivo (o de su clase), o un aviso si no hay. */
function primeraFrase(string $ext, string $texto): string
{
    $bloque = null;
    if (in_array($ext, ['php', 'java', 'js'], true)) {
        if (preg_match('~/\*\*?\s*(.*?)\*/~s', $texto, $m) === 1) {
            $bloque = $m[1];
        }
    } elseif ($ext === 'md' && preg_match('/^#\s+(.+)$/m', $texto, $m) === 1) {
        $bloque = $m[1];
    }
    if ($bloque === null) {
        return '(sin descripción)';
    }
    $limpio = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/^\s*\*\s?/m', '', $bloque)));
    if (preg_match('/^(.+?\.)(?:\s|$)/u', $limpio, $m) === 1) {
        $limpio = $m[1];
    }
    $limpio = rtrim($limpio, ':. ') . '.';
    $limpio = str_replace("\t", ' ', $limpio);
    return mb_strlen($limpio) > 220 ? mb_substr($limpio, 0, 217) . '…' : $limpio;
}

/** @return array<string,string> ruta → descripción, de la tabla guardada */
function descripcionesGuardadas(string $archivo): array
{
    $descripciones = [];
    foreach (Lineas::filasDelArchivo($archivo, count(COLUMNAS)) as $i => $fila) {
        if ($i > 0 && count($fila) > 4) {
            $descripciones[$fila[0]] = $fila[4];
        }
    }
    return $descripciones;
}

/**
 * @param array<string,array<string,mixed>> $filas por ruta
 * @param array<string,string> $descripciones ruta → descripción guardada
 * @return list<array<string,mixed>> las filas de las carpetas, con lo que suman sus archivos
 */
function carpetas(array $filas, array $descripciones): array
{
    $acumulado = [];
    foreach ($filas as $ruta => $fila) {
        $partes = explode('/', $ruta);
        array_pop($partes);
        for ($n = 1; $n <= count($partes); $n++) {
            $dir = implode('/', array_slice($partes, 0, $n)) . '/';
            $acumulado[$dir][] = $fila;
        }
    }
    ksort($acumulado, SORT_STRING);
    $salida = [];
    foreach ($acumulado as $dir => $hijos) {
        $suma = static fn (string $c): int => array_sum(array_map(static fn (array $f): int => (int) $f[$c], $hijos));
        $codigo = array_filter($hijos, static fn (array $f): bool => in_array($f['lenguaje'], ['PHP', 'Java', 'JavaScript'], true));
        $notas = array_values(array_map(static fn (array $f): int => (int) $f['puntaje'], $codigo));
        $media = $notas === [] ? null : (int) round(array_sum($notas) / count($notas));
        $lenguajes = array_values(array_unique(array_map(static fn (array $f): string => (string) $f['lenguaje'], $hijos)));
        sort($lenguajes);
        $fila = [
            'ruta' => $dir, 'emoji' => str_starts_with($dir, '_Garbage') ? '🚧' : '📁', 'tipo' => 'carpeta',
            'nombre' => basename($dir), 'descripcion' => $descripciones[$dir] ?? '(sin descripción)',
            'lenguaje' => implode('+', $lenguajes), 'version_minima' => '-',
            'lineas' => $suma('lineas'), 'loc' => $suma('loc'), 'comentarios' => $suma('comentarios'), 'bytes' => $suma('bytes'),
            'calidad' => $media === null ? '-' : letra($media), 'puntaje' => $media ?? '-',
            'tiene_comentarios' => '-', 'datos_en_duro' => '-', 'deprecated' => '-', 'usa_red' => '-', 'lee_archivos' => '-',
            'probado' => '-', 'contiene_emoji' => '-', 'pendientes' => '-', 'linea_mas_larga' => max(array_map(static fn (array $f): int => (int) $f['linea_mas_larga'], $hijos)),
            'marcas' => '',
        ];
        $salida[] = $fila;
    }
    return $salida;
}

function tabla(string $raiz, string $guardado): string
{
    $descripciones = is_file($guardado) ? descripcionesGuardadas($guardado) : [];
    $filas = [];
    foreach (archivos($raiz) as $ruta) {
        $filas[$ruta] = analiza($raiz, $ruta, $descripciones);
    }
    $todas = array_merge(array_values($filas), carpetas($filas, $descripciones));
    // Cada carpeta va justo antes de su contenido: su ruta sin la barra final ordena antes que la de sus archivos.
    $clave = static fn (array $f): string => rtrim((string) $f['ruta'], '/') . ($f['tipo'] === 'carpeta' ? '' : "\0");
    usort($todas, static fn (array $a, array $b): int => strcmp($clave($a), $clave($b)));
    $texto = implode("\t", COLUMNAS) . "\n";
    foreach ($todas as $fila) {
        $texto .= implode("\t", array_map(static fn (string $c): string => str_replace(["\t", "\n"], ' ', (string) $fila[$c]), COLUMNAS)) . "\n";
    }
    return $texto;
}

$raiz = dirname(__DIR__);
$guardado = $raiz . '/manifiesto.tsv';
$nuevo = tabla($raiz, $guardado);

if (in_array('--comprobar', $argv, true)) {
    if (!is_file($guardado)) {
        Consola::fallar('Falta manifiesto.tsv: corre  php bin/manifiesto.php');
    }
    if (str_contains($nuevo, '(sin descripción)')) {
        Consola::fallar('Hay filas de manifiesto.tsv sin descripción: escríbela en la columna «descripcion» y corre  php bin/manifiesto.php');
    }
    if ($nuevo !== file_get_contents($guardado)) {
        Consola::fallar('manifiesto.tsv no está al día con los archivos: corre  php bin/manifiesto.php  y sube lo que cambie.');
    }
    $n = substr_count($nuevo, "\n") - 1;
    echo "manifiesto.tsv al día ({$n} filas).\n";
    exit(0);
}

file_put_contents($guardado, $nuevo);
echo 'manifiesto.tsv escrito (' . (substr_count($nuevo, "\n") - 1) . " filas).\n";

<?php
declare(strict_types=1);

namespace ChatLibros\Manifiesto;

use ChatLibros\Texto\Lineas;

/** Lo que se mide de un archivo (líneas, banderas, nota de calidad) para una fila del manifiesto. */
final class AnalizadorDeArchivo
{
    /** Lo que se pone en la columna «descripcion» cuando falta: con esto, --comprobar falla. */
    public const SIN_DESCRIPCION = '(sin descripción)';

    /** Todo el código de las pruebas (PHP y Java) junto, para ver qué clases nombran. */
    public static function textoDePruebas(string $raiz): string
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
    public static function analiza(string $raiz, string $ruta, array $descripciones): array
    {
        $bytes = (string) file_get_contents("{$raiz}/{$ruta}");
        $texto = $bytes;
        $ext = ClasificadorDeArchivos::extensionDe($ruta);
        $tipo = ClasificadorDeArchivos::tipoDe($ruta);
        $esCodigo = ClasificadorDeArchivos::esCodigo($ext);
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
            if (ClasificadorDeArchivos::esComentario($l, $ext)) {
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

        $probado = '-';
        if (($tipo === 'codigo') && !str_starts_with($ruta, 'bin/') && !str_starts_with($ruta, '_Garbage/') && !str_starts_with($ruta, 'web/')) {
            $clase = pathinfo($ruta, PATHINFO_FILENAME);
            $pruebas = self::textoDePruebas($raiz);
            $probado = preg_match('/\b' . preg_quote($clase, '/') . '\b/', $pruebas) === 1 ? 'si' : 'no';
            if ($clase === 'cargar') {
                $probado = 'si';
            }
        }

        [$calidad, $puntaje] = self::calidad($ruta, $ext, $tipo, $bytes, $texto, $lineas, $loc, $larga, (int) $pendientes, $probado);
        $emojiEnTexto = preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}\x{2B55}\x{FE0F}]/u', $texto) === 1;

        $fila = [
            'ruta' => $ruta,
            'emoji' => ClasificadorDeArchivos::emojiDe($ruta, $tipo),
            'tipo' => $tipo,
            'nombre' => basename($ruta),
            'descripcion' => $descripciones[$ruta] ?? self::primeraFrase($ext, $texto),
            'lenguaje' => ClasificadorDeArchivos::lenguajeDe($ruta),
            'version_minima' => ClasificadorDeArchivos::versionMinima($ruta, $texto),
            'lineas' => $total,
            'loc' => $loc,
            'comentarios' => $comentarios,
            'bytes' => strlen($bytes),
            'calidad' => $calidad,
            'puntaje' => $puntaje,
            'tiene_comentarios' => self::siNo($esCodigo ? $comentarios > 0 : null),
            'datos_en_duro' => self::siNo($esCodigo ? $datos >= 8 : null),
            'deprecated' => self::siNo($esCodigo ? $deprecated : null),
            'usa_red' => self::siNo($esCodigo ? $usaRed : null),
            'lee_archivos' => self::siNo($esCodigo ? $leeArchivos : null),
            'probado' => $probado,
            'contiene_emoji' => self::siNo($emojiEnTexto),
            'pendientes' => $esCodigo ? (string) $pendientes : '-',
            'linea_mas_larga' => $larga,
        ];
        $fila['marcas'] = self::marcas($fila);
        return $fila;
    }

    /**
     * Nota de 0 a 100 y letra (A ≥ 90, B ≥ 75, C ≥ 60, D). El código se mide por seis cosas y los demás archivos
     * por sus propias comprobaciones de forma; ver README.md («Manifiesto»).
     *
     * @param list<string> $lineas
     * @return array{string,int}
     */
    public static function calidad(string $ruta, string $ext, string $tipo, string $bytes, string $texto, array $lineas, int $loc, int $larga, int $pendientes, string $probado): array
    {
        if (ClasificadorDeArchivos::esCodigo($ext)) {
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
            return [self::letra($p), $p];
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
        return [self::letra($p), $p];
    }

    /** «si», «no» o, si la columna no vale para ese archivo, «-». */
    private static function siNo(?bool $valor): string
    {
        return $valor === null ? '-' : ($valor ? 'si' : 'no');
    }

    public static function letra(int $puntaje): string
    {
        return $puntaje >= 90 ? 'A' : ($puntaje >= 75 ? 'B' : ($puntaje >= 60 ? 'C' : 'D'));
    }

    /** @param array<string,mixed> $fila */
    public static function marcas(array $fila): string
    {
        $marcas = '';
        $marcas .= $fila['calidad'] === 'A' ? '🏆' : ($fila['calidad'] === 'D' ? '🩹' : '');
        $marcas .= $fila['tiene_comentarios'] === 'si' ? '💬' : ($fila['tiene_comentarios'] === 'no' ? '🔇' : '');
        $marcas .= $fila['datos_en_duro'] === 'si' ? '🗃️' : '';
        $marcas .= $fila['deprecated'] === 'si' ? '⚠️' : '';
        $marcas .= $fila['usa_red'] === 'si' ? '🔌' : '';
        $marcas .= $fila['lee_archivos'] === 'si' ? '📂' : '';
        $marcas .= $fila['probado'] === 'si' ? '🧪' : ($fila['probado'] === 'no' ? '🚫' : '');
        $marcas .= $fila['contiene_emoji'] === 'si' ? '😀' : '';
        $marcas .= $fila['pendientes'] !== '-' && $fila['pendientes'] !== '0' ? '📌' : '';
        return $marcas;
    }

    /** La primera frase del comentario de cabecera del archivo (o de su clase), o un aviso si no hay. */
    public static function primeraFrase(string $ext, string $texto): string
    {
        $bloque = null;
        if (ClasificadorDeArchivos::esCodigo($ext)) {
            if (preg_match('~/\*\*?\s*(.*?)\*/~s', $texto, $m) === 1) {
                $bloque = $m[1];
            }
        } elseif ($ext === 'md' && preg_match('/^#\s+(.+)$/m', $texto, $m) === 1) {
            $bloque = $m[1];
        }
        if ($bloque === null) {
            return self::SIN_DESCRIPCION;
        }
        $limpio = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/^\s*\*\s?/m', '', $bloque)));
        if (preg_match('/^(.+?\.)(?:\s|$)/u', $limpio, $m) === 1) {
            $limpio = $m[1];
        }
        $limpio = rtrim($limpio, ':. ') . '.';
        $limpio = str_replace("\t", ' ', $limpio);
        return mb_strlen($limpio) > 220 ? mb_substr($limpio, 0, 217) . '…' : $limpio;
    }
}

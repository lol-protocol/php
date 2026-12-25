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
        $texto = (string) file_get_contents("{$raiz}/{$ruta}");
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

        [$calidad, $puntaje] = NotaDeCalidad::de($ext, $texto, $lineas, $loc, $larga, (int) $pendientes, $probado);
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
            'bytes' => strlen($texto),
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

    /** «si», «no» o, si la columna no vale para ese archivo, «-». */
    private static function siNo(?bool $valor): string
    {
        return $valor === null ? '-' : ($valor ? 'si' : 'no');
    }

    /** La letra de una nota (ver NotaDeCalidad). */
    public static function letra(int $puntaje): string
    {
        return NotaDeCalidad::letra($puntaje);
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

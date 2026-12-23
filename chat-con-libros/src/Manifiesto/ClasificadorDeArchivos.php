<?php
declare(strict_types=1);

namespace ChatLibros\Manifiesto;

use ChatLibros\Rutas;

/** Qué es cada archivo: su tipo, su lenguaje, su emoji, la versión mínima que pide y si una línea es comentario. */
final class ClasificadorDeArchivos
{
    /** Lo que declara composer.json («php»: «>=8.1») y lo que prueba la CI (8.1, 8.3 y 8.4): ningún archivo de PHP baja de ahí. */
    public const PISO_PHP = '8.1';

    /** La extensión de un archivo, en minúsculas y sin punto. */
    public static function extensionDe(string $ruta): string
    {
        return strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
    }

    /** Si una extensión es de las que se miden como código. */
    public static function esCodigo(string $ext): bool
    {
        return in_array($ext, ['php', 'java', 'js'], true);
    }

    public static function tipoDe(string $ruta): string
    {
        $ext = self::extensionDe($ruta);
        return match (true) {
            str_starts_with($ruta, '_Garbage/') && $ext !== 'php' => 'archivo',
            str_starts_with($ruta, 'pruebas/') && $ext === 'php',
            str_starts_with($ruta, 'java/pruebas/') => 'prueba',
            str_starts_with($ruta, Rutas::EJEMPLOS . '/') => 'ejemplo',
            str_starts_with($ruta, 'docs/'), $ext === 'mmd' => 'diagrama',
            str_starts_with($ruta, 'web/') => 'web',
            $ext === 'md' => 'documento',
            in_array($ext, ['tsv', 'json', 'txt'], true) => 'dato',
            self::esCodigo($ext) => 'codigo',
            default => 'configuracion',
        };
    }

    public static function lenguajeDe(string $ruta): string
    {
        return match (self::extensionDe($ruta)) {
            'php' => 'PHP', 'java' => 'Java', 'js' => 'JavaScript', 'html' => 'HTML', 'css' => 'CSS', 'mmd' => 'Mermaid',
            'tsv' => 'TSV', 'json' => 'JSON', 'txt' => 'texto', 'md' => 'Markdown', default => 'texto',
        };
    }

    public static function emojiDe(string $ruta, string $tipo): string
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
    public static function versionMinima(string $ruta, string $texto): string
    {
        $ext = self::extensionDe($ruta);
        if ($ext === 'php') {
            $reglas = [
                '8.3' => '/\bconst\s+(?:string|int|float|bool|array)\s+[A-Z_]+\s*=|#\[\\\\?Override\]|\bjson_validate\(|\bmb_str_pad\(/',
                '8.2' => '/\breadonly\s+class\b/',
                '8.1' => '/\breadonly\s+(?:[?\w\\\\]+\s+)?\$|\benum\s+[A-Z]|:\s*never\b|\(\.\.\.\)|\barray_is_list\(/',
                '8.0' => '/\bmatch\s*\(|\bstr_(?:contains|starts_with|ends_with)\(|\?->|:\s*\??mixed\b|#\[|\?\?\s*throw\b'
                    . '|\(\s*(?:private|public|protected)\s+(?:readonly\s+)?[?\w\\\\]+\s+\$/',
                '7.4' => '/\bfn\s*\(|\?\?=/',
            ];
            $version = self::primeraQueCumple($reglas, $texto) ?? self::PISO_PHP;
            return version_compare($version, self::PISO_PHP, '>') ? $version : self::PISO_PHP;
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
            return self::primeraQueCumple($reglas, $texto) ?? '7';
        }
        if ($ext === 'js') {
            return preg_match('/\?\.|\?\?|\bimport\s|\bexport\s/', $texto) === 1 ? 'ES2020' : 'ES2015';
        }
        return '-';
    }

    /** @param array<int|string,string> $reglas versión → patrón, de la más nueva a la más vieja */
    private static function primeraQueCumple(array $reglas, string $texto): ?string
    {
        foreach ($reglas as $version => $patron) {
            if (preg_match($patron, $texto) === 1) {
                return (string) $version;
            }
        }
        return null;
    }

    /** Cuántas líneas son solo comentario, según el lenguaje. */
    public static function esComentario(string $linea, string $ext): bool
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
}

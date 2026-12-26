<?php
declare(strict_types=1);

namespace ChatLibros\Manifiesto;

/** La versión de PHP, de Java o de JavaScript que pide un archivo, por los rasgos que usa: una detección por patrones, no un compilador. */
final class VersionMinima
{
    /** Lo que declara composer.json («php»: «>=8.1») y lo que prueba la CI (de 8.1 a 8.5): ningún archivo de PHP baja de ahí. */
    public const PISO_PHP = '8.1';

    /** Versión → lo que apareció en ella, de la más nueva a la más vieja. */
    private const PHP = [
        '8.3' => '/\bconst\s+(?:string|int|float|bool|array)\s+[A-Z_]+\s*=|#\[\\\\?Override\]|\bjson_validate\(|\bmb_str_pad\(/',
        '8.2' => '/\breadonly\s+class\b/',
        '8.1' => '/\breadonly\s+(?:[?\w\\\\]+\s+)?\$|\benum\s+[A-Z]|:\s*never\b|\(\.\.\.\)|\barray_is_list\(/',
        '8.0' => '/\bmatch\s*\(|\bstr_(?:contains|starts_with|ends_with)\(|\?->|:\s*\??mixed\b|#\[|\?\?\s*throw\b'
            . '|\(\s*(?:private|public|protected)\s+(?:readonly\s+)?[?\w\\\\]+\s+\$/',
        '7.4' => '/\bfn\s*\(|\?\?=/',
    ];
    private const JAVA = [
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

    /** El mínimo de PHP, de Java o de JavaScript que pide el archivo, por lo que usa; «-» si no es código. */
    public static function de(string $ruta, string $texto): string
    {
        $ext = ClasificadorDeArchivos::extensionDe($ruta);
        if ($ext === 'php') {
            $version = self::primeraQueCumple(self::PHP, $texto) ?? self::PISO_PHP;
            return version_compare($version, self::PISO_PHP, '>') ? $version : self::PISO_PHP;
        }
        if ($ext === 'java') {
            return self::primeraQueCumple(self::JAVA, $texto) ?? '7';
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
}

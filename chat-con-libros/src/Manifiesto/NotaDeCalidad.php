<?php
declare(strict_types=1);

namespace ChatLibros\Manifiesto;

/** La nota de calidad de un archivo en el manifiesto: el código, por seis cosas; los demás, por su forma. */
final class NotaDeCalidad
{
    /**
     * Nota de 0 a 100 y letra (A ≥ 90, B ≥ 75, C ≥ 60, D). El código se mide por seis cosas y los demás archivos
     * por sus propias comprobaciones de forma; ver README.md («Manifiesto»).
     *
     * @param list<string> $lineas
     * @return array{string,int}
     */
    public static function de(string $ext, string $texto, array $lineas, int $loc, int $larga, int $pendientes, string $probado): array
    {
        if (ClasificadorDeArchivos::esCodigo($ext)) {
            $puntos = 0;
            $cabecera = implode("\n", array_slice($lineas, 0, 25));
            $puntos += preg_match('~/\*|^\s*//~m', $cabecera) === 1
                || preg_match('~/\*\*[^/]*\*/\s*(?:#\[[^\]]*\]\s*)*(?:public |final |abstract |readonly )*(?:class|interface|enum|record)\b~s', $texto) === 1 ? 20 : 0;
            $puntos += match ($ext) {
                'php' => str_contains($texto, 'declare(strict_types=1);') ? 15 : 0,
                'java' => preg_match('/\b(?:final\s+class|record|interface|enum)\b/', $texto) === 1 ? 15 : 0,
                default => preg_match('/\bvar\s/', $texto) === 1 ? 0 : 15,
            };
            $puntos += $pendientes === 0 ? 10 : 0;
            $puntos += $larga <= 140 ? 15 : ($larga <= 200 ? 7 : 0);
            $puntos += $loc <= 400 ? 20 : ($loc <= 600 ? 10 : 0);
            $puntos += $probado === 'no' ? 0 : 20;
            return [self::letra($puntos), $puntos];
        }
        $puntos = 100;
        $puntos -= $texto !== '' && !str_ends_with($texto, "\n") ? 25 : 0;
        $puntos -= str_contains($texto, "\r") ? 25 : 0;
        $puntos -= str_starts_with($texto, "\xEF\xBB\xBF") ? 25 : 0;
        $puntos -= !mb_check_encoding($texto, 'UTF-8') ? 25 : 0;
        if ($ext === 'json') {
            $puntos -= json_decode($texto) === null ? 50 : 0;
        }
        if ($ext === 'mmd') {
            $puntos -= preg_match('/^\s*(?:%%.*\n|---[\s\S]*?---\n)*\s*(?:flowchart|graph|sequenceDiagram|classDiagram|stateDiagram|erDiagram|C4Context)/', $texto) === 1 ? 0 : 50;
        }
        foreach ($lineas as $linea) {
            if (preg_match('/[ \t]+$/', $linea) === 1 && !in_array($ext, ['md', 'txt'], true)) {
                $puntos -= 10;
                break;
            }
        }
        $puntos = max(0, $puntos);
        return [self::letra($puntos), $puntos];
    }

    public static function letra(int $puntaje): string
    {
        return $puntaje >= 90 ? 'A' : ($puntaje >= 75 ? 'B' : ($puntaje >= 60 ? 'C' : 'D'));
    }
}

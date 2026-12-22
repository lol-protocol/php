<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Las citas por número que un documento hace a otro: «decisión 12», «decisiones 21, 22 y 30», «Pregunta 9», «filas 5 y 14». */
final class Citas
{
    /** La lista entera de números; lo que dice «de `CUMPLIMIENTO…`» justo después es de otro documento. */
    private const PATRON = '/\b(decisi(?:ón|ones)|pendientes?|puntos?|preguntas?|filas?) (\d++(?:(?:, | y | e )\d++)*+)(?! de `CUMPLIMIENTO)/iu';

    /**
     * Cada número citado, con el tipo en singular y minúscula y la posición de la cita.
     * @return list<array{string,int,int}> [tipo, número, posición]
     */
    public static function deNumeros(string $texto): array
    {
        $citas = [];
        foreach (Markdown::coincidencias(self::PATRON, $texto) as [$cita, $posicion]) {
            [$palabra, $numeros] = explode(' ', strtolower($cita), 2);
            $tipo = str_starts_with($palabra, 'decisi') ? 'decisión' : rtrim($palabra, 's');
            foreach (Markdown::coincidencias('/\d+/', $numeros) as [$numero]) {
                $citas[] = [$tipo, (int) $numero, $posicion];
            }
        }
        return $citas;
    }

    /** El documento que se nombra justo antes de una cita («docs/06, filas 12 y 15» → «06»), o null si no hay. */
    public static function documentoAntesDe(string $texto, int $posicion): ?string
    {
        $antes = substr($texto, max(0, $posicion - 60), min(60, $posicion));
        return Markdown::coincidencias('/docs\/(\d\d)[\w\-.]*`?, $/D', $antes, 1)[0][0] ?? null;
    }
}

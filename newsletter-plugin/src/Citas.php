<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Las citas por número que un documento hace a otro: «decisión 12», «decisiones 21 y 22», «pendiente 3», «punto 5», «pregunta 9». */
final class Citas
{
    private const PATRON = '/\b(decisi(?:ón|ones)|pendientes?|puntos?|preguntas?) (\d+)(?:(?: y | e |, )(\d+))?/u';

    /**
     * Cada número citado, con el tipo en singular y la posición de la cita.
     * @return list<array{string,int,int}> [tipo, número, posición]
     */
    public static function deNumeros(string $texto): array
    {
        $citas = [];
        if (!preg_match_all(self::PATRON, $texto, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }
        foreach ($m as $c) {
            $tipo = str_starts_with($c[1][0], 'decisi') ? 'decisión' : rtrim($c[1][0], 's');
            $citas[] = [$tipo, (int) $c[2][0], $c[0][1]];
            if (isset($c[3]) && $c[3][1] >= 0) {
                $citas[] = [$tipo, (int) $c[3][0], $c[0][1]];
            }
        }
        return $citas;
    }
}

<?php
declare(strict_types=1);

namespace ChatLibros\Web;

use ChatLibros\Chat\Dialogo;

/**
 * El historial que manda el navegador (los turnos anteriores) es una entrada de otra persona: se valida su forma y su
 * tamaño, y solo se queda con los últimos turnos que cuentan.
 *
 * @phpstan-import-type Turno from Dialogo
 */
final class HistorialDelCliente
{
    /** Caracteres máximos de la pregunta o de la respuesta de un turno. */
    public const MAX_TURNO = 2000;

    /**
     * @return list<Turno>|null null si no tiene el formato esperado
     */
    public static function validar(mixed $crudo): ?array
    {
        if (!is_array($crudo) || count($crudo) > 2 * Dialogo::MAX_HISTORIAL) {
            return null;
        }
        $turnos = [];
        foreach ($crudo as $turno) {
            if (!is_array($turno) || !is_string($turno['pregunta'] ?? null) || !is_string($turno['respuesta'] ?? null)
                || mb_strlen($turno['pregunta']) > self::MAX_TURNO || mb_strlen($turno['respuesta']) > self::MAX_TURNO) {
                return null;
            }
            $turnos[] = ['pregunta' => $turno['pregunta'], 'respuesta' => $turno['respuesta']];
        }
        return array_slice($turnos, -Dialogo::MAX_HISTORIAL);
    }
}

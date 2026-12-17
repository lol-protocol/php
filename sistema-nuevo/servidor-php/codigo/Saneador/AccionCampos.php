<?php

declare(strict_types=1);

namespace SistemaNuevo\Saneador;

/** Los campos propios de cada tipo de acción cruda. */
final class AccionCampos
{
    /**
     * Sanea los campos específicos de cada tipo de acción (comentario, endpoint +
     * código HTTP, tamaño de archivo) y los escribe en $limpio.
     *
     * @param array<string,mixed> $limpio
     * @param array<string,mixed> $crudo
     */
    public static function aplicar(array &$limpio, array $crudo, string $tipo): void
    {
        if ($tipo === 'review_submit' || $tipo === 'support_ticket') {
            $limpio['comment'] = Primitivas::texto($crudo['comment'] ?? null, 300);
        }

        if ($tipo === 'api_call') {
            $limpio['endpoint'] = Primitivas::texto($crudo['endpoint'] ?? null, 120);
            $limpio['http_status'] = Primitivas::codigoHttp($crudo['http_status'] ?? null);
        }

        if (isset($crudo['file_size_kb'])) {
            $tamano = Primitivas::numero($crudo['file_size_kb']);
            $limpio['file_size_kb'] = ($tamano !== null && $tamano > 0) ? round($tamano, 1) : null;
        }
    }
}

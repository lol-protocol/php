<?php
declare(strict_types=1);

namespace ChatLibros\Web;

/**
 * La web es solo para esta computadora: se atiende si el Host es localhost y, cuando el navegador manda Origin,
 * si es el mismo sitio (así otra página abierta en el navegador no puede hacer preguntas a escondidas).
 */
final class SoloLocal
{
    /**
     * @param array<string,string> $cabeceras
     * @return string|null el motivo del rechazo, o null si el pedido es local
     */
    public static function rechazo(array $cabeceras): ?string
    {
        $host = strtolower($cabeceras['host'] ?? '');
        $nombre = (string) preg_replace('/:\d+$/', '', $host);
        if (!in_array($nombre, ['localhost', '127.0.0.1', '[::1]'], true)) {
            return 'Solo se atiende desde localhost.';
        }
        $origen = $cabeceras['origin'] ?? null;
        if ($origen !== null && $origen !== '') {
            $autoridad = parse_url($origen, PHP_URL_HOST);
            $puerto = parse_url($origen, PHP_URL_PORT);
            $deOrigen = strtolower((is_string($autoridad) ? $autoridad : '') . ($puerto !== null && $puerto !== false ? ':' . $puerto : ''));
            if ($deOrigen !== $host) {
                return 'El pedido viene de otro sitio.';
            }
        }
        return null;
    }
}

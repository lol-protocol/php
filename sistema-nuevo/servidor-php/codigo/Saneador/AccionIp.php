<?php

declare(strict_types=1);

namespace SistemaNuevo\Saneador;

use DateTimeImmutable;
use DateTimeZone;

/** La IP de una acción cruda y el país que se deduce de ella. */
final class AccionIp
{
    /**
     * Sanea la IP y sus datos derivados (país de la IP, proveedor, hora local) y
     * los escribe en $limpio. La hora local se deriva del huso horario del país de
     * la IP aplicado sobre el timestamp UTC ya saneado — no viene del crudo.
     *
     * @param array<string,mixed> $limpio
     * @param array<string,mixed> $crudo
     * @param array{paises_validos: string[], offset_por_pais: array<string,float>} $contexto
     */
    public static function aplicar(array &$limpio, array $crudo, string $timestampUtc, array $contexto): void
    {
        $ip = Primitivas::ip($crudo['ip'] ?? null);
        if ($ip === null) {
            return;
        }
        $limpio['ip'] = $ip;
        $limpio['ip_isp'] = Primitivas::texto($crudo['ip_isp'] ?? null, 80);

        $paisIp = Primitivas::codigoPais($crudo['ip_country'] ?? null, $contexto['paises_validos']);
        $limpio['ip_country'] = $paisIp;
        if ($paisIp === null) {
            return;
        }

        $fechaUtc = DateTimeImmutable::createFromFormat(MarcaTemporal::FORMATO_FECHA, $timestampUtc, new DateTimeZone('UTC'));
        if ($fechaUtc === false) {
            return;
        }
        $offsetMinutos = (int) round(($contexto['offset_por_pais'][$paisIp] ?? 0) * 60);
        $limpio['ip_local_time'] = $fechaUtc->modify(sprintf('%+d minutes', $offsetMinutos))->format('H:i:s');
    }
}

<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Los intentos fallidos de entrada de un usuario, por origen: quién está bloqueado y cuándo caducan los fallos. */
final class Intentos
{
    /** @param array<string, mixed> $u */
    public static function bloqueadoEn(array $u, string $origen, int $ahora): bool
    {
        return isset($u['intentos'][$origen]['bloqueado_hasta'])
            && (int) $u['intentos'][$origen]['bloqueado_hasta'] > $ahora;
    }

    /**
     * Quita los orígenes sin bloqueo cuyos últimos fallos ya salieron de la ventana.
     *
     * @param array<string, array<string, mixed>> $intentos
     * @return array<string, array<string, mixed>>
     */
    public static function podar(array $intentos, int $ahora): array
    {
        foreach ($intentos as $origen => $i) {
            $bloqueado = isset($i['bloqueado_hasta']) && (int) $i['bloqueado_hasta'] > $ahora;
            $reciente = isset($i['ultimo']) && (int) $i['ultimo'] + Usuarios::BLOQUEO_SEGUNDOS > $ahora;
            if (!$bloqueado && !$reciente) {
                unset($intentos[$origen]);
            }
        }
        return $intentos;
    }
}

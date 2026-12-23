<?php

declare(strict_types=1);

namespace App\Cli\PedidosRetiro;

use App\Cli\Consola;
use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Nucleo\Tiempo;

/**
 * El listado que sale por cron: los pedidos que esperan, los ocultos que nadie decidió y lo que se depuró.
 * No dice quién pidió ni qué escribió. No imprime nada si no hay nada que decir.
 */
final class Listado
{
    /**
     * @param list<array<string, mixed>> $pendientes
     * @param list<array<string, mixed>> $ocultos
     * @param list<int> $ocultados los que esta misma corrida acaba de ocultar
     * @param list<mixed> $depurados
     * @return int 0 si nada está vencido, 1 si algún pedido vencido sigue pendiente
     */
    public static function imprimir(array $pendientes, array $ocultos, array $ocultados, array $depurados, Argumentos $a): int
    {
        $meses = $a->meses;
        $horas = $a->horas;
        if ($depurados !== []) {
            echo Consola::cuantos(
                count($depurados),
                "Se borraron los datos personales de %d pedido resuelto hace más de {$meses} meses.\n",
                "Se borraron los datos personales de %d pedidos resueltos hace más de {$meses} meses.\n"
            );
        }
        if (($pendientes === [] && $ocultos === []) || ($a->soloOcultados && $ocultados === [])) {
            return 0;
        }

        $tarde = static fn(array $p): bool => $p['horas'] >= $horas;

        $vencidos = 0;
        if ($pendientes !== []) {
            echo Consola::cuantos(
                count($pendientes),
                "%d pedido de retiro espera respuesta (plazo: {$horas} h):\n",
                "%d pedidos de retiro esperan respuesta (plazo: {$horas} h):\n"
            );
        }
        foreach ($pendientes as $p) {
            $queda = in_array($p['id'], $ocultados, true) ? 'VENCIDO: oculto automáticamente' : ($tarde($p) ? 'VENCIDO' : '');
            if ($tarde($p) && !in_array($p['id'], $ocultados, true)) {
                $vencidos++;
            }
            printf(
                "%s  espera hace %s%s\n",
                self::pedido($p),
                Tiempo::duracion($p['horas']),
                $queda === '' ? '' : "  {$queda}"
            );
        }
        if ($pendientes !== []) {
            echo "\nDecide en /0/3/: ocultar mientras revisa, retirar o rechazar.\n";
        }

        if ($ocultos !== []) {
            self::ocultosSinDecidir($ocultos, $pendientes === [], $meses);
        }

        return $vencidos > 0 ? 1 : 0;
    }

    /**
     * Un pedido en una línea: número, página y motivo, nunca quién pidió ni qué escribió.
     *
     * @param array<string, mixed> $pedido
     */
    public static function pedido(array $pedido): string
    {
        return sprintf('  n.º %d  %s %d  «%s»', $pedido['id'], $pedido['tipo'], $pedido['recurso_id'], RetiroRepository::MOTIVOS[$pedido['motivo']] ?? $pedido['motivo']);
    }

    /** @param list<array<string, mixed>> $ocultos */
    private static function ocultosSinDecidir(array $ocultos, bool $sinPendientes, int $meses): void
    {
        echo ($sinPendientes ? '' : "\n") . Consola::cuantos(
            count($ocultos),
            "%d pedido de retiro oculto sigue sin decidirse (su página sigue en 410):\n",
            "%d pedidos de retiro ocultos siguen sin decidirse (sus páginas siguen en 410):\n"
        );
        foreach ($ocultos as $o) {
            printf(
                "%s  oculto hace %d d%s\n",
                self::pedido($o),
                $o['dias'],
                $o['dias'] >= $meses * 30 ? "  (más de {$meses} meses: sus datos personales siguen guardados hasta que lo decidas)" : ''
            );
        }
        echo "\nDecide en /0/3/: retirar o rechazar (con --depurar se borran sus datos personales a los {$meses} meses de resuelto).\n";
    }
}

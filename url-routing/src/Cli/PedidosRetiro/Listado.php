<?php

declare(strict_types=1);

namespace App\Cli\PedidosRetiro;

use App\Repositories\Genealogy\RetiroRepository;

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
            echo count($depurados) === 1
                ? "Se borraron los datos personales de 1 pedido resuelto hace más de {$meses} meses.\n"
                : 'Se borraron los datos personales de ' . count($depurados) . " pedidos resueltos hace más de {$meses} meses.\n";
        }
        if (($pendientes === [] && $ocultos === []) || ($a->soloOcultados && $ocultados === [])) {
            return 0;
        }

        $espera = static fn(int $h): string => $h < 24 ? "{$h} h" : intdiv($h, 24) . ' d ' . ($h % 24) . ' h';
        $tarde = static fn(array $p): bool => $p['horas'] >= $horas;

        $vencidos = 0;
        if ($pendientes !== []) {
            echo count($pendientes) === 1
                ? "1 pedido de retiro espera respuesta (plazo: {$horas} h):\n"
                : count($pendientes) . " pedidos de retiro esperan respuesta (plazo: {$horas} h):\n";
        }
        foreach ($pendientes as $p) {
            $queda = in_array($p['id'], $ocultados, true) ? 'VENCIDO: oculto automáticamente' : ($tarde($p) ? 'VENCIDO' : '');
            if ($tarde($p) && !in_array($p['id'], $ocultados, true)) {
                $vencidos++;
            }
            printf(
                "  n.º %d  %s %d  «%s»  espera hace %s%s\n",
                $p['id'],
                $p['tipo'],
                $p['recurso_id'],
                RetiroRepository::MOTIVOS[$p['motivo']] ?? $p['motivo'],
                $espera($p['horas']),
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

    /** @param list<array<string, mixed>> $ocultos */
    private static function ocultosSinDecidir(array $ocultos, bool $sinPendientes, int $meses): void
    {
        echo ($sinPendientes ? '' : "\n") . (count($ocultos) === 1
            ? "1 pedido de retiro oculto sigue sin decidirse (su página sigue en 410):\n"
            : count($ocultos) . " pedidos de retiro ocultos siguen sin decidirse (sus páginas siguen en 410):\n");
        foreach ($ocultos as $o) {
            printf(
                "  n.º %d  %s %d  «%s»  oculto hace %d d%s\n",
                $o['id'],
                $o['tipo'],
                $o['recurso_id'],
                RetiroRepository::MOTIVOS[$o['motivo']] ?? $o['motivo'],
                $o['dias'],
                $o['dias'] >= $meses * 30 ? "  (más de {$meses} meses: sus datos personales siguen guardados hasta que lo decidas)" : ''
            );
        }
        echo "\nDecide en /0/3/: retirar o rechazar (con --depurar se borran sus datos personales a los {$meses} meses de resuelto).\n";
    }
}

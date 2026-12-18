<?php

declare(strict_types=1);

namespace App\Cli\PedidosRetiro;

use App\Repositories\Genealogy\RetiroRepository;

/**
 * `--solo-nuevos`: avisa de los pedidos que llegaron desde la última vez, y de nada más. Número, página y motivo,
 * nunca quién pidió ni qué escribió: el correo de cron viaja en claro.
 */
final class AvisoDeNuevos
{
    public static function ejecutar(RetiroRepository $repo): int
    {
        $nuevos = $repo->avisarNuevos();
        if ($nuevos !== []) {
            echo count($nuevos) === 1 ? "Llegó 1 pedido de retiro:\n" : 'Llegaron ' . count($nuevos) . " pedidos de retiro:\n";
            foreach ($nuevos as $n) {
                printf("  n.º %d  %s %d  «%s»\n", $n['id'], $n['tipo'], $n['recurso_id'], RetiroRepository::MOTIVOS[$n['motivo']] ?? $n['motivo']);
            }
            echo "\nDecide en /0/3/: ocultar mientras revisa, retirar o rechazar.\n";
        }

        return 0;
    }
}

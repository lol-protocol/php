<?php

declare(strict_types=1);

namespace App\Cli\PedidosRetiro;

use App\Cli\Consola;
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
            echo Consola::cuantos(count($nuevos), "Llegó %d pedido de retiro:\n", "Llegaron %d pedidos de retiro:\n");
            foreach ($nuevos as $n) {
                printf("  n.º %d  %s %d  «%s»\n", $n['id'], $n['tipo'], $n['recurso_id'], RetiroRepository::MOTIVOS[$n['motivo']] ?? $n['motivo']);
            }
            echo "\nDecide en /0/3/: ocultar mientras revisa, retirar o rechazar.\n";
        }

        return 0;
    }
}

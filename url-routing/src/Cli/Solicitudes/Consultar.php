<?php

declare(strict_types=1);

namespace App\Cli\Solicitudes;

use App\Cli\Consola;
use App\Repositories\Genealogy\ExclusionRepository;
use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Datos\Database;
use App\Support\Nucleo\Tiempo;

/** Lo que solo lee: una solicitud (`--ver`), las que llegaron (`--solo-nuevas`) y las que esperan (sin opciones). */
final class Consultar
{
    public static function ver(SolicitudRepository $repo, Argumentos $a): int
    {
        $s = $repo->ver((int)$a->numero);
        if ($s === null) {
            return Consola::error("No existe la solicitud {$a->numero}.\n");
        }
        printf("Solicitud n.º %d — %s sobre la persona %d (%s, recibida el %s)\n", $s['id'], SolicitudRepository::DERECHOS[$s['derecho']], $s['persona_id'], $s['estado'], $s['creado_en']);
        if ($s['depurado_en'] !== null) {
            echo "Su correo y su texto se borraron el {$s['depurado_en']}.\n";
        } else {
            echo "Responder a: {$s['contacto']}\n\n{$s['detalle']}\n";
        }
        if ($s['cerrada_en'] !== null) {
            echo "\nCerrada el {$s['cerrada_en']}" . ($s['nota'] !== null && $s['nota'] !== '' ? ": {$s['nota']}" : '') . ".\n";
        }

        return 0;
    }

    public static function nuevas(Database $db, SolicitudRepository $repo): int
    {
        $nuevas = $repo->avisarNuevas();
        if ($nuevas !== []) {
            echo Consola::cuantos(count($nuevas), "Llegó %d solicitud de datos:\n", "Llegaron %d solicitudes de datos:\n");
            foreach ($nuevas as $n) {
                printf("  n.º %d  %s  persona %d\n", $n['id'], $n['derecho'], $n['persona_id']);
            }
            echo "\nLéela con: php bin/solicitudes.php --ver=N (y recuerda comprobar quién pide: docs/SOLICITUDES.md).\n";
        }
        Exclusiones::nuevas((new ExclusionRepository($db))->avisarNuevas());

        return 0;
    }

    public static function pendientes(Database $db, SolicitudRepository $repo): int
    {
        Exclusiones::pendientes((new ExclusionRepository($db))->enEspera());
        $pendientes = $repo->pendientes();
        if ($pendientes === []) {
            return 0;
        }
        echo Consola::cuantos(count($pendientes), "%d solicitud de datos espera respuesta:\n", "%d solicitudes de datos esperan respuesta:\n");
        foreach ($pendientes as $p) {
            printf(
                "  n.º %d  %s  persona %d  lleva %s\n",
                $p['id'],
                $p['derecho'],
                $p['persona_id'],
                Tiempo::duracion($p['horas'])
            );
        }
        echo "\nLéelas con: php bin/solicitudes.php --ver=N (y recuerda comprobar quién pide: docs/SOLICITUDES.md).\n";

        return 0;
    }
}

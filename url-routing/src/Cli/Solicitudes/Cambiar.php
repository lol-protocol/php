<?php

declare(strict_types=1);

namespace App\Cli\Solicitudes;

use App\Cli\Consola;
use App\Repositories\Genealogy\EntregaRepository;
use App\Repositories\Genealogy\ExclusionRepository;
use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Datos\Database;

/** Lo que cambia algo: cerrar una solicitud (`--atender`, `--rechazar`) y borrar lo viejo (`--depurar`). */
final class Cambiar
{
    public static function cerrar(SolicitudRepository $repo, Argumentos $a): int
    {
        if (!$repo->cerrar((int)$a->numero, (string)$a->accion, $a->nota)) {
            return Consola::error("No hay una solicitud pendiente {$a->numero}: no existe o ya estaba cerrada.\n");
        }
        echo "La solicitud {$a->numero} quedó como «" . SolicitudRepository::CIERRES[(string)$a->accion] . "».\n";

        return 0;
    }

    public static function depurar(Database $db, SolicitudRepository $repo, Argumentos $a): int
    {
        $meses = $a->meses;
        $borradas = $repo->depurar($meses);
        if ($borradas !== []) {
            echo count($borradas) === 1
                ? "Se borraron el correo y el texto de 1 solicitud cerrada hace más de {$meses} meses.\n"
                : 'Se borraron el correo y el texto de ' . count($borradas) . " solicitudes cerradas hace más de {$meses} meses.\n";
        }
        $entregas = (new EntregaRepository($db))->depurar($meses);
        if ($entregas > 0) {
            echo $entregas === 1
                ? "Se borró 1 entrega con clave vencida hace más de {$meses} meses.\n"
                : "Se borraron {$entregas} entregas con clave vencidas hace más de {$meses} meses.\n";
        }
        $correos = (new ExclusionRepository($db))->depurarContactos($meses);
        if ($correos > 0) {
            echo $correos === 1
                ? "Se borró el correo de 1 solicitud de exclusión decidida hace más de {$meses} meses.\n"
                : "Se borraron los correos de {$correos} solicitudes de exclusión decididas hace más de {$meses} meses.\n";
        }

        return 0;
    }
}

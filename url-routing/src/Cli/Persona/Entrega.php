<?php

declare(strict_types=1);

namespace App\Cli\Persona;

use App\Cli\Consola;
use App\Repositories\Genealogy\EntregaRepository;
use App\Support\Datos\Database;
use App\Support\Web\SitioUrl;

/** La orden `entrega` de bin/persona.php: un enlace y una clave para leer lo guardado, o `--revocar` para terminarlas. */
final class Entrega
{
    public static function ejecutar(Database $db, Argumentos $a): int
    {
        $id = $a->id;
        $entregas = new EntregaRepository($db);
        if ($a->revocar) {
            $n = $entregas->revocar($id);
            echo $n === 0
                ? "La persona {$id} no tenía entregas vigentes.\n"
                : Consola::cuantos($n, 'Se terminó %d entrega vigente', 'Se terminaron %d entregas vigentes') . " de la persona {$id}.\n";

            return 0;
        }
        $e = $entregas->crear($id, $a->dias ?? EntregaRepository::VIGENCIA_DIAS);
        $base = SitioUrl::de('SITE_URL_GENEALOGY', 'https://TU-DOMINIO');
        echo "Entrega {$e['id']} para la persona {$id}: vigente hasta el {$e['vence_en']}, se abre hasta " . EntregaRepository::MAX_VISTAS
            . ' veces y se bloquea con ' . EntregaRepository::MAX_INTENTOS . " claves malas.\n\n"
            . "Enlace (mándalo por un medio):\n  {$base}/e/{$e['token']}/\n\n"
            . "Clave (mándala por OTRO medio; no se vuelve a mostrar):\n  {$e['clave']}\n\n"
            . "La página muestra lo que el sitio oculta a un visitante. Mándalos solo después de comprobar quién pide (docs/SOLICITUDES.md).\n"
            . "Si se mandan al medio equivocado: php bin/persona.php entrega {$id} --revocar\n";

        return 0;
    }
}

<?php

declare(strict_types=1);

namespace App\Cli\Persona;

use App\Repositories\Genealogy\RectificacionRepository;
use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Datos\Database;

/**
 * Las órdenes de bin/persona.php que corrigen: `rectificar` (cambia un campo de la ficha; sin --confirmar solo dice qué
 * haría) y `rectificacion` (anota una corrección hecha a mano, sin el valor).
 */
final class Corregir
{
    public static function rectificar(Database $db, Argumentos $a): int
    {
        $id = $a->id;
        [$campo, $valor] = explode('=', (string)$a->que, 2);
        $r = (new RectificacionRepository($db))->rectificar($id, $campo, $valor, $a->suceso, $a->pedido, $a->confirmar);
        echo $a->confirmar
            ? "Corregido {$campo} de la persona {$id}. Anotada la corrección {$r['correccion']} (sin el valor).\n"
            : "Se corregiría {$campo} de la persona {$id}.\n";
        echo RectificacionRepository::loQueVeUnVisitante($r) . "\n";
        if ($r['aviso_grupo'] !== null) {
            echo $r['aviso_grupo'] . "\n";
        }
        echo $a->confirmar ? "Mira la página como visitante y como propietario.\n" : "Nada cambió. Para hacerlo, repetir con --confirmar.\n";

        return 0;
    }

    public static function rectificacion(SupresionRepository $repo, Argumentos $a): int
    {
        $numero = $repo->rectificar($a->id, (string)$a->que, $a->pedido);
        echo "Anotada la corrección {$numero}: {$a->que} de la persona {$a->id}. No se guardó ningún valor.\n";

        return 0;
    }
}

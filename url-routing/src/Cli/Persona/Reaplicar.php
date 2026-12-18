<?php

declare(strict_types=1);

namespace App\Cli\Persona;

use App\Repositories\Genealogy\SupresionRepository;

/** `reaplicar`: quién volvió al restaurar una copia de seguridad, y quitarla otra vez con --confirmar. */
final class Reaplicar
{
    public static function ejecutar(SupresionRepository $repo, Argumentos $a): int
    {
        $volvieron = $repo->volvieron();
        if ($volvieron === []) {
            echo "Ninguna persona suprimida está en la base: no hay nada que volver a quitar.\n";

            return 0;
        }
        echo count($volvieron) . ' ' . (count($volvieron) === 1 ? 'persona suprimida volvió' : 'personas suprimidas volvieron')
            . ' con la copia de seguridad: ' . implode(', ', $volvieron) . ".\n";
        if (!$a->confirmar) {
            echo "Nada cambió. Para quitarlas otra vez, repetir con --confirmar.\n";

            return 0;
        }
        $repo->reaplicar();
        echo "Quitadas otra vez.\n";

        return 0;
    }
}

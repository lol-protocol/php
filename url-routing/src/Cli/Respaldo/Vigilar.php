<?php

declare(strict_types=1);

namespace App\Cli\Respaldo;

use App\Cli\Consola;
use App\Support\Operacion\Copias;

/** `--vigilar`: dice por STDERR qué sitio no tiene una copia reciente (cron lo manda por correo). */
final class Vigilar
{
    public static function ejecutar(Argumentos $a): int
    {
        try {
            $problemas = (new Copias($a->destino))->vigilar($a->sitios, (int)$a->vigilar);
        } catch (\InvalidArgumentException $e) {
            return Consola::error(Argumentos::USO . $e->getMessage() . "\n", Consola::USO);
        }
        foreach ($problemas as $problema) {
            fwrite(STDERR, $problema . "\n");
        }

        return $problemas === [] ? 0 : 1;
    }
}

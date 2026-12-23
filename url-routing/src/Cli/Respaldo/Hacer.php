<?php

declare(strict_types=1);

namespace App\Cli\Respaldo;

use App\Cli\Consola;
use App\Support\Datos\Database;
use App\Support\Nucleo\Config;
use App\Support\Operacion\Copias;

/** Sin opciones de modo: copia cada sitio, borra las viejas y, si se pidió, las manda. Un sitio que falla no frena a los otros. */
final class Hacer
{
    public static function ejecutar(Argumentos $a): int
    {
        try {
            $copias = new Copias($a->destino, $a->dias, Config::lista($a->cifrarPara));
        } catch (\InvalidArgumentException $e) {
            return Consola::error(Argumentos::USO . $e->getMessage() . "\n", Consola::USO);
        }
        $fallos = 0;
        foreach ($a->sitios as $sitio) {
            try {
                $archivo = $copias->respaldar($sitio, ...Database::credenciales($sitio));
                $copias->rotar($sitio);
                if ($a->enviar !== '') {
                    $copias->enviar($a->enviar, $archivo);
                }
            } catch (\RuntimeException $e) {
                $fallos++;
                fwrite(STDERR, "Copia de {$sitio}: " . $e->getMessage() . "\n");
            }
        }

        return $fallos === 0 ? 0 : 1;
    }
}

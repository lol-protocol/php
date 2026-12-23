<?php

declare(strict_types=1);

namespace App\Cli\Respaldo;

use App\Cli\Consola;
use App\Support\Nucleo\Carpetas;
use App\Support\Operacion\Copias;

/** Sin opciones de modo: copia cada sitio, borra las viejas y, si se pidió, las manda. Un sitio que falla no frena a los otros. */
final class Hacer
{
    public static function ejecutar(Argumentos $a): int
    {
        try {
            $copias = new Copias($a->destino, $a->dias, array_values(array_filter(array_map('trim', explode(',', $a->cifrarPara)), static fn(string $d): bool => $d !== '')));
        } catch (\InvalidArgumentException $e) {
            return Consola::error(Argumentos::USO . $e->getMessage() . "\n", Consola::USO);
        }
        $fallos = 0;
        foreach ($a->sitios as $sitio) {
            $sufijo = strtoupper($sitio);
            // The same variables Database::forSite() reads; the default of a site with none is its SQLite file under var/.
            $dsn = (string)(getenv("DB_DSN_{$sufijo}") ?: 'sqlite:' . Carpetas::datos() . "/{$sitio}.sqlite");
            try {
                $archivo = $copias->respaldar($sitio, $dsn, (string)(getenv("DB_USER_{$sufijo}") ?: ''), (string)(getenv("DB_PASSWORD_{$sufijo}") ?: ''));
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

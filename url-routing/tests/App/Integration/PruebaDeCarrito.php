<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use Tests\Support\PruebaDeSitio;

/** Lo común de las pruebas del carrito: cambiar algo del POS mientras corre la prueba y dejarlo como estaba. */
abstract class PruebaDeCarrito extends PruebaDeSitio
{
    /** Runs $work with the POS database changed by $sql, then undoes it with $restore. */
    protected function conCambioEnPos(string $sql, string $restore, callable $work): void
    {
        $db = new Database('sqlite:' . self::$dir . '/pos.sqlite');
        $db->execute($sql);
        try {
            $work();
        } finally {
            $db->execute($restore);
        }
    }
}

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
        $db->ejecutar($sql);
        try {
            $work();
        } finally {
            $db->ejecutar($restore);
        }
    }

    /** Agrega $cantidad de $sku al carrito de la sesión. @return int el estado de la respuesta */
    protected function agregar(string $sku, int $cantidad, string $sid, string $token): int
    {
        return $this->post(self::POS, '/c/1/', ['sku' => $sku, 'cantidad' => (string)$cantidad], $sid, $token)[0];
    }

    /** La página del carrito de la sesión. */
    protected function verCarrito(string $sid): string
    {
        return $this->get(self::POS, '/c/', 'GET', '', $sid)[1];
    }
}

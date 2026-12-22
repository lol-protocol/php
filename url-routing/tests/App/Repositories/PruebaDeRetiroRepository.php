<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas del repositorio de pedidos de retiro: los dos motores y cómo se envejece un pedido. */
abstract class PruebaDeRetiroRepository extends TestCase
{
    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    /** Moves a pedido's arrival back in time, so a test does not have to wait for a deadline. */
    protected static function llegoHace(\App\Support\Datos\Database $db, int $numero, int $horas, int $ahora): void
    {
        $db->execute('UPDATE pedidos_retiro SET creado_en = ? WHERE id = ?', [date('Y-m-d H:i:s', $ahora - $horas * 3600), $numero]);
    }
}

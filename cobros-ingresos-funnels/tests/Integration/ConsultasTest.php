<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Repositories\Consultas;
use PHPUnit\Framework\TestCase;

/** Lo que devuelve cada forma de leer del trait Consultas, con filas, sin ninguna y con un NULL. Solo lee: no toca ninguna tabla. */
final class ConsultasTest extends TestCase
{
    public function testFilasDevuelveTodasOUnArregloVacio(): void
    {
        $sql = 'SELECT n FROM generate_series(1, 3) AS n WHERE n > :minimo ORDER BY n';

        self::assertSame([['n' => 2], ['n' => 3]], (new RepositorioDePrueba())->filas($sql, [':minimo' => 1]));
        self::assertSame([], (new RepositorioDePrueba())->filas($sql, [':minimo' => 9]));
    }

    public function testFilaDevuelveLaPrimeraONull(): void
    {
        $sql = 'SELECT n FROM generate_series(1, 3) AS n WHERE n > :minimo ORDER BY n';

        self::assertSame(['n' => 2], (new RepositorioDePrueba())->fila($sql, [':minimo' => 1]));
        self::assertNull((new RepositorioDePrueba())->fila($sql, [':minimo' => 9]));
    }

    public function testValorDevuelveLaPrimeraColumnaONull(): void
    {
        self::assertSame(0, (new RepositorioDePrueba())->valor('SELECT 0, 5'), 'un cero no es «no hay filas»');
        self::assertNull((new RepositorioDePrueba())->valor('SELECT 1 WHERE false'));
        self::assertNull((new RepositorioDePrueba())->valor('SELECT NULL'));
    }

    public function testEjecutarDiceCuantasFilasToco(): void
    {
        self::assertSame(0, (new RepositorioDePrueba())->ejecutar('UPDATE boletas SET concepto = concepto WHERE id = :id', [':id' => -1])->rowCount());
    }
}

/** Un repositorio que solo tiene el trait, con sus metodos a la vista. */
final class RepositorioDePrueba
{
    use Consultas {
        ejecutar as public;
        filas as public;
        fila as public;
        valor as public;
    }
}

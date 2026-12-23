<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Nucleo\Argumentos;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArgumentosTest extends TestCase
{
    public function testLeeBanderasYValores(): void
    {
        self::assertSame(
            ['--simular' => '', '--archivo' => 'a=b.json'],
            Argumentos::leer(['--simular', '--archivo=a=b.json'], ['--simular'], ['--archivo'])
        );
        self::assertSame([], Argumentos::leer([], ['--simular']));
    }

    public function testElSueltoSoloSeAdmiteSiSePideYUnaSolaVez(): void
    {
        self::assertSame(['' => '7', '--simular' => ''], Argumentos::leer(['7', '--simular'], ['--simular'], [], true));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Argumento desconocido: 8');

        Argumentos::leer(['7', '8'], ['--simular'], [], true);
    }

    /** @return iterable<string, array{string, string}> */
    public static function errores(): iterable
    {
        yield 'desconocido' => ['--simulat', 'Argumento desconocido: --simulat'];
        yield 'suelto' => ['r.json', 'Argumento desconocido: r.json'];
        yield 'bandera con valor' => ['--simular=no', 'No lleva valor: --simular=no'];
        yield 'valor vacio' => ['--archivo=', 'Falta el valor: --archivo='];
        yield 'sin valor' => ['--archivo', 'Falta el valor: --archivo'];
    }

    #[DataProvider('errores')]
    public function testLoQueNoEntiendeEsUnError(string $argumento, string $mensaje): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($mensaje);

        Argumentos::leer([$argumento], ['--simular'], ['--archivo']);
    }

    public function testUnArgumentoRepetidoEsUnError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Argumento repetido: --simular');

        Argumentos::leer(['--simular', '--simular'], ['--simular']);
    }
}

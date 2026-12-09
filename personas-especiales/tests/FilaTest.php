<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Fila;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class FilaTest extends TestCase
{
    use PostgresDePrueba;

    public function testTextoDevuelveElValor(): void
    {
        self::assertSame('hola', Fila::texto(['a' => 'hola'], 'a'));
    }

    /** @dataProvider valoresQueNoSonTexto */
    public function testTextoRechazaLoQueNoEsTexto(mixed $valor): void
    {
        $this->expectException(UnexpectedValueException::class);
        Fila::texto(['a' => $valor], 'a');
    }

    /** @return iterable<string, array{mixed}> */
    public static function valoresQueNoSonTexto(): iterable
    {
        yield 'entero' => [5];
        yield 'nulo' => [null];
        yield 'arreglo' => [['x']];
        yield 'booleano' => [false];
    }

    public function testTextoRechazaUnaColumnaQueNoEsta(): void
    {
        $this->expectException(UnexpectedValueException::class);
        Fila::texto(['a' => 'x'], 'b');
    }

    public function testTextoONuloAceptaNuloYTexto(): void
    {
        self::assertNull(Fila::textoONulo(['a' => null], 'a'));
        self::assertSame('x', Fila::textoONulo(['a' => 'x'], 'a'));
    }

    public function testTextoONuloRechazaUnTipoRaro(): void
    {
        $this->expectException(UnexpectedValueException::class);
        Fila::textoONulo(['a' => 7], 'a');
    }

    public function testDeFetch(): void
    {
        self::assertNull(Fila::deFetch(false));
        self::assertSame(['a' => 1], Fila::deFetch(['a' => 1]));
    }

    public function testDeFetchRechazaAlgoQueNoEsUnaFila(): void
    {
        $this->expectException(UnexpectedValueException::class);
        Fila::deFetch('texto');
    }

    public function testTodasYUnaLeenLasFilasDeUnaConsulta(): void
    {
        $pdo = $this->abrir();
        $sql = 'SELECT n::text AS n FROM generate_series(1, 4) AS n WHERE n > :minimo ORDER BY n';

        self::assertSame([['n' => '3'], ['n' => '4']], Fila::todas($pdo, $sql, ['minimo' => 2]));
        self::assertSame(['n' => '3'], Fila::una($pdo, $sql, ['minimo' => 2]));
        self::assertSame([], Fila::todas($pdo, $sql, ['minimo' => 9]));
        self::assertNull(Fila::una($pdo, $sql, ['minimo' => 9]));
    }
}

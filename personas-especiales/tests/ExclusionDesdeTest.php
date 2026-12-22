<?php

declare(strict_types=1);

namespace Tests;

use InvalidArgumentException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\TestCase;

/** Exclusion::desde(): reconstruir una solicitud guardada solo si es coherente. */
final class ExclusionDesdeTest extends TestCase
{
    use ConSolicitudes;

    public function testDesdeReconstruyeUnaActiva(): void
    {
        $e = Exclusion::desde(
            's-9', 9, 'familiar_fallecido', 'seguridad', 'Acta.', 'activa',
            $this->t0, $this->t0->modify('+1 day'),
        );

        self::assertSame(Estado::Activa, $e->estado());
        self::assertSame(Solicitante::FamiliarFallecido, $e->solicitante());
    }

    public function testDesdeRechazaActivaSinPrueba(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'privacidad_personal', null, 'activa', $this->t0, $this->t0);
    }

    public function testDesdeRechazaSolicitanteDesconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'religion', 'privacidad_personal', null, 'pendiente', $this->t0, $this->t0);
    }

    public function testDesdeRechazaEstadoDesconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'privacidad_personal', null, 'borrada', $this->t0, $this->t0);
    }

    public function testDesdeRechazaCambioAnteriorAlAlta(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'privacidad_personal', null, 'pendiente', $this->t0, $this->t0->modify('-1 day'));
    }

    /** @dataProvider razonesLibres */
    public function testDesdeRechazaUnaRazonQueNoEsDeLaListaCerrada(string $razon): void
    {
        // Lo que ya estuviera guardado como texto libre no se reconstruye: la lista es cerrada.
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'otro', null, 'rechazada', $this->t0, $this->t0, $razon);
    }

    /** @return iterable<string, array{string}> */
    public static function razonesLibres(): iterable
    {
        yield 'texto libre' => ['No es de esa religión.'];
        yield 'vacía' => [''];
        yield 'otra capitalización' => ['OTRA'];
    }

    public function testCadaRazonDeRechazoSeGuardaTalCual(): void
    {
        foreach (RazonRechazo::cases() as $razon) {
            self::assertSame($razon, $this->pendiente()->rechazar($razon, $this->t0)->razon());
        }
    }

    /** @dataProvider combinacionesIncoherentes */
    public function testDesdeRechazaUnEstadoQueNoTieneLoQueLeCorresponde(string $estado, ?string $prueba, ?string $razon): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'otro', $prueba, $estado, $this->t0, $this->t0, $razon);
    }

    /** @return iterable<string, array{string, ?string, ?string}> */
    public static function combinacionesIncoherentes(): iterable
    {
        yield 'pendiente con prueba' => ['pendiente', 'una prueba', null];
        yield 'pendiente con razón' => ['pendiente', null, 'otra'];
        yield 'activa sin prueba' => ['activa', null, null];
        yield 'activa con razón' => ['activa', 'una prueba', 'otra'];
        yield 'revocada sin prueba' => ['revocada', null, null];
        yield 'revocada con razón' => ['revocada', 'una prueba', 'otra'];
        yield 'rechazada sin razón' => ['rechazada', null, null];
        yield 'rechazada con prueba' => ['rechazada', 'una prueba', null];
        yield 'rechazada con prueba y razón' => ['rechazada', 'una prueba', 'otra'];
    }

    /** @dataProvider combinacionesCoherentes */
    public function testDesdeAceptaCadaEstadoConLoQueLeCorresponde(string $estado, ?string $prueba, ?string $razon): void
    {
        $e = Exclusion::desde('s-9', 9, 'persona', 'otro', $prueba, $estado, $this->t0, $this->t0, $razon);

        self::assertSame($estado, $e->estado()->value);
        self::assertSame($prueba, $e->prueba());
        self::assertSame($razon, $e->razon()?->value);
    }

    /** @return iterable<string, array{string, ?string, ?string}> */
    public static function combinacionesCoherentes(): iterable
    {
        yield 'pendiente' => ['pendiente', null, null];
        yield 'activa' => ['activa', 'una prueba', null];
        yield 'revocada' => ['revocada', 'una prueba', null];
        yield 'rechazada' => ['rechazada', null, 'otra'];
    }
}

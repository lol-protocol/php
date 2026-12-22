<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use InvalidArgumentException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\TestCase;

/** Las transiciones de estado de una solicitud. */
final class ExclusionTest extends TestCase
{
    use ConSolicitudes;

    public function testSolicitarQuedaPendienteSinPrueba(): void
    {
        $e = $this->pendiente();

        self::assertSame(Estado::Pendiente, $e->estado());
        self::assertNull($e->prueba());
        self::assertFalse($e->estaActiva());
        self::assertSame(Solicitante::Persona, $e->solicitante());
    }

    public function testVerificarActivaConPrueba(): void
    {
        $t1 = $this->t0->modify('+1 day');
        $e = $this->pendiente()->verificar('Cédula presentada en la oficina.', $t1);

        self::assertSame(Estado::Activa, $e->estado());
        self::assertTrue($e->estaActiva());
        self::assertSame('Cédula presentada en la oficina.', $e->prueba());
        self::assertEquals($t1, $e->cambiadaEn());
        self::assertEquals($this->t0, $e->creadaEn());
    }

    public function testVerificarSinPruebaVacia(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pendiente()->verificar('   ', $this->t0);
    }

    public function testRechazarGuardaLaRazonYNoActiva(): void
    {
        $e = $this->pendiente()->rechazar(RazonRechazo::SinPruebaSuficiente, $this->t0);

        self::assertSame(Estado::Rechazada, $e->estado());
        self::assertFalse($e->estaActiva());
        self::assertSame(RazonRechazo::SinPruebaSuficiente, $e->razon());
        self::assertNull($e->prueba(), 'La razón de un rechazo no es una prueba.');
    }

    public function testRevocarSoloDesdeActiva(): void
    {
        $activa = $this->pendiente()->verificar('Acta de defunción.', $this->t0);
        $revocada = $activa->revocar($this->t0->modify('+5 days'));

        self::assertSame(Estado::Revocada, $revocada->estado());
        self::assertFalse($revocada->estaActiva());
        self::assertSame('Acta de defunción.', $revocada->prueba());

        $this->expectException(DomainException::class);
        $this->pendiente()->revocar($this->t0);
    }

    public function testEstadosFinalesNoCambian(): void
    {
        $rechazada = $this->pendiente()->rechazar(RazonRechazo::NoCorresponde, $this->t0);

        $this->expectException(DomainException::class);
        $rechazada->verificar('Otra prueba.', $this->t0);
    }

    public function testNoSePuedeRechazarUnaActiva(): void
    {
        $activa = $this->pendiente()->verificar('Prueba.', $this->t0);

        $this->expectException(DomainException::class);
        $activa->rechazar(RazonRechazo::Otra, $this->t0);
    }

    public function testInmutable(): void
    {
        $original = $this->pendiente();
        $original->verificar('Prueba.', $this->t0->modify('+1 day'));

        self::assertSame(Estado::Pendiente, $original->estado());
    }

    public function testNoVuelveAtrasEnElTiempo(): void
    {
        $e = $this->pendiente()->verificar('Prueba.', $this->t0->modify('+1 day'));

        $this->expectException(InvalidArgumentException::class);
        $e->revocar($this->t0);
    }
}

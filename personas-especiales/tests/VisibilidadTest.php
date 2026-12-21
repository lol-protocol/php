<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Estado;
use PersonasEspeciales\RegistroEnMemoria;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\Visibilidad;
use PHPUnit\Framework\TestCase;

final class VisibilidadTest extends TestCase
{
    use ConSolicitudes;

    private RegistroEnMemoria $registro;
    private Visibilidad $visibilidad;

    protected function setUp(): void
    {
        $this->registro = new RegistroEnMemoria();
        $this->visibilidad = new Visibilidad($this->registro);
    }

    private function excluir(string $id, int $persona): void
    {
        $e = $this->pendiente($id, $persona, Motivo::PrivacidadPersonal)
            ->verificar('Cédula presentada.', $this->t0);
        $this->registro->insertar($e);
    }

    public function testPersonaSinRegistroEsVisible(): void
    {
        self::assertTrue($this->visibilidad->esVisible(404));
    }

    public function testExcluidaNoEsVisibleNiConectableNiExportable(): void
    {
        $this->excluir('s-1', 1);

        self::assertFalse($this->visibilidad->esVisible(1));
        self::assertFalse($this->visibilidad->puedeExportar(1));
        self::assertFalse($this->visibilidad->puedeConectar(1, 2));
        self::assertFalse($this->visibilidad->puedeConectar(2, 1));
    }

    public function testConectarSoloSiAmbasSonVisibles(): void
    {
        self::assertTrue($this->visibilidad->puedeConectar(2, 3));
    }

    public function testPendienteNoExcluye(): void
    {
        $pendiente = $this->pendiente('s-2', 4, Motivo::PrivacidadPersonal, Solicitante::Apoderado);
        $this->registro->insertar($pendiente);

        self::assertTrue($this->visibilidad->esVisible(4));
    }

    public function testRechazadaNoExcluye(): void
    {
        $rechazada = $this->pendiente('s-3', 5, Motivo::PrivacidadPersonal)
            ->rechazar(RazonRechazo::NoCorresponde, $this->t0);
        $this->registro->insertar($rechazada);

        self::assertTrue($this->visibilidad->esVisible(5));
    }

    public function testRevocadaVuelveAVerse(): void
    {
        $this->excluir('s-4', 6);
        self::assertFalse($this->visibilidad->esVisible(6));

        $activa = $this->registro->activasDe(6)[0];
        $this->registro->actualizar($activa->revocar($this->t0->modify('+1 day')), Estado::Activa);

        self::assertTrue($this->visibilidad->esVisible(6));
    }

    public function testFiltrarQuitaExcluidasYConservaElOrden(): void
    {
        $this->excluir('s-5', 8);

        self::assertSame(
            [7, 9, 10],
            $this->visibilidad->filtrar([7, 8, 9, 10]),
        );
    }

    public function testConExclusionActivaDevuelveCadaPersonaUnaVez(): void
    {
        $this->excluir('s-8', 12);
        $this->excluir('s-10', 13);

        $excluidas = $this->registro->conExclusionActiva([12, 13, 14, 12]);
        sort($excluidas);

        self::assertSame([12, 13], $excluidas);
    }

    public function testUnaPersonaPuedeTenerVariasSolicitudesConElTiempoPeroSoloUnaAbierta(): void
    {
        // Una revocada se puede volver a pedir (p. ej. lo pide después su familia): solo una cuenta a la vez.
        $this->excluir('s-6', 11);
        $this->registro->actualizar($this->registro->porId('s-6')?->revocar($this->t0) ?? self::fail('s-6'), Estado::Activa);
        self::assertTrue($this->visibilidad->esVisible(11), 'revocada: se ve otra vez');
        $this->excluir('s-7', 11);
        $activas = $this->registro->activasDe(11);

        self::assertCount(1, $activas);
        self::assertFalse($this->visibilidad->esVisible(11));
    }
}

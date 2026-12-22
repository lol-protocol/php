<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Estado;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\Visibilidad;
use PHPUnit\Framework\TestCase;

/** Corre contra PostgreSQL de verdad (ver PostgresDePrueba). */
/** El ciclo de una solicitud en PostgreSQL: se guarda, se lee, cambia y deja de ocultar. */
final class RegistroPdoCicloTest extends TestCase
{
    use ConRegistroPdo;

    public function testInsertarYLeerUnaActiva(): void
    {
        $activa = $this->pendiente('s-1', 1, Motivo::PrivacidadPersonal, Solicitante::FamiliarFallecido)
            ->verificar('Acta de defunción.', $this->t0->modify('+1 day'));
        $this->registro->insertar($activa);

        $leidas = $this->registro->activasDe(1);

        self::assertCount(1, $leidas);
        self::assertSame('s-1', $leidas[0]->id());
        self::assertSame(Solicitante::FamiliarFallecido, $leidas[0]->solicitante());
        self::assertSame('Acta de defunción.', $leidas[0]->prueba());
        self::assertEquals($this->t0->modify('+1 day'), $leidas[0]->cambiadaEn());
    }

    public function testPendienteNoSeLeeComoActiva(): void
    {
        $this->registro->insertar($this->pendiente('s-2', 2, Motivo::PrivacidadPersonal));

        self::assertSame([], $this->registro->activasDe(2));
    }

    public function testActualizarCambiaLaMismaSolicitudSinDuplicarla(): void
    {
        $pendiente = $this->pendiente('s-3', 3, Motivo::PrivacidadPersonal, Solicitante::Apoderado);
        $this->registro->insertar($pendiente);
        $this->registro->actualizar($pendiente->verificar('Poder notarial.', $this->t0->modify('+1 day')), Estado::Pendiente);

        self::assertCount(1, $this->registro->activasDe(3));
        $total = (int) $this->pdo->query('SELECT count(*) FROM exclusion')->fetchColumn();
        self::assertSame(1, $total);
    }

    public function testRevocarLaSacaDeLaPolitica(): void
    {
        $activa = $this->activa('s-4', 4, Motivo::PrivacidadPersonal);
        $this->registro->insertar($activa);

        $visibilidad = new Visibilidad($this->registro);
        self::assertFalse($visibilidad->esVisible(4));

        $this->registro->actualizar($activa->revocar($this->t0->modify('+2 days')), Estado::Activa);
        self::assertTrue($visibilidad->esVisible(4));
    }
}

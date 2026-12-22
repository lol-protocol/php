<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\RegistroExclusiones;
use PersonasEspeciales\RegistroPdo;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\TestCase;

/** Corre contra PostgreSQL de verdad (ver PostgresDePrueba). */
/** Corre contra PostgreSQL de verdad (ver PostgresDePrueba): insertar, actualizar y la carrera entre revisores. */
final class RegistroPdoTest extends TestCase
{
    use ConRegistroPdo;
    use ConUnaAbiertaPorPersona;

    private function registroParaUnaAbierta(): RegistroExclusiones
    {
        return $this->registro;
    }

    public function testInsertarRechazaUnIdRepetidoYNoTocaLaOriginal(): void
    {
        $this->registro->insertar($this->pendiente('s-1', 1, Motivo::Seguridad));

        try {
            $this->registro->insertar($this->pendiente('s-1', 99, Motivo::Otro, Solicitante::Apoderado));
            self::fail('Debía fallar.');
        } catch (DomainException) {
            // esperado
        }

        $original = $this->registro->porId('s-1');
        self::assertSame(1, $original?->personaId());
        self::assertSame(Motivo::Seguridad, $original->motivo());
    }

    public function testActualizarFallaSiOtroCambioElEstado(): void
    {
        $pendiente = $this->pendiente();
        $this->registro->insertar($pendiente);
        $this->registro->actualizar($pendiente->verificar('Cédula.', $this->t0), Estado::Pendiente);

        // Alguien más rechazaría la misma solicitud leída como pendiente: ya no lo está.
        $this->expectException(DomainException::class);
        $this->registro->actualizar($pendiente->rechazar(RazonRechazo::NoCorresponde, $this->t0), Estado::Pendiente);
    }

    public function testActualizarFallaSiLaSolicitudNoExiste(): void
    {
        $fantasma = $this->pendiente('fantasma', 1);

        $this->expectException(DomainException::class);
        $this->registro->actualizar($fantasma->verificar('Cédula.', $this->t0), Estado::Pendiente);
    }

    public function testActualizarSoloCambiaLoQueUnaTransicionCambia(): void
    {
        $this->registro->insertar($this->pendiente('s-1', 1, Motivo::Seguridad));

        // Un objeto con el mismo id pero otra persona, otro motivo y otra fecha de alta: solo debe
        // entrar lo que una transición cambia (estado, prueba, fecha del cambio).
        $distinto = Exclusion::desde(
            's-1', 99, 'apoderado', 'otro', 'Cédula.', 'activa',
            $this->t0->modify('-5 days'), $this->t0->modify('+1 day'),
        );
        $this->registro->actualizar($distinto, Estado::Pendiente);

        $guardada = $this->registro->porId('s-1');
        self::assertSame(1, $guardada?->personaId());
        self::assertSame(Solicitante::Persona, $guardada->solicitante());
        self::assertSame(Motivo::Seguridad, $guardada->motivo());
        self::assertEquals($this->t0, $guardada->creadaEn());
        self::assertSame(Estado::Activa, $guardada->estado());
        self::assertSame('Cédula.', $guardada->prueba());
    }

    public function testDosRevisoresALaVezSoloUnoGana(): void
    {
        $revisorA = new RegistroPdo($this->pdo);
        $revisorB = new RegistroPdo($this->abrir()); // otra conexión: otro revisor
        $revisorA->insertar($this->pendiente());

        // Los dos leen la solicitud como pendiente...
        $vistaA = $revisorA->porId('s-1');
        $vistaB = $revisorB->porId('s-1');
        self::assertNotNull($vistaA);
        self::assertNotNull($vistaB);

        // ...A la verifica, y B, que decidió con la vista vieja, ya no puede rechazarla.
        $revisorA->actualizar($vistaA->verificar('Cédula.', $this->t0), Estado::Pendiente);
        try {
            $revisorB->actualizar($vistaB->rechazar(RazonRechazo::NoCorresponde, $this->t0), Estado::Pendiente);
            self::fail('B pisó el cambio de A.');
        } catch (DomainException) {
            // esperado
        }

        self::assertSame(Estado::Activa, $revisorA->porId('s-1')?->estado());
    }
}

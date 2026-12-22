<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Evento;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\TipoEvento;
use PHPUnit\Framework\TestCase;

/** Gestión de solicitudes: el camino completo y los errores, sobre registro y auditoría en memoria. */
final class GestionTest extends TestCase
{
    use ConGestionEnMemoria;

    public function testElCaminoCompletoDejaUnEventoPorPaso(): void
    {
        [$gestion, $registro, $auditoria] = $this->enMemoria();

        $gestion->solicitar('s-1', 1, Solicitante::Persona, Motivo::PrivacidadPersonal, 'solicitante-1', $this->t0);
        $gestion->verificar('s-1', 'Cédula.', 'revisor-9', $this->t0->modify('+1 day'));
        $gestion->revocar('s-1', 'revisor-9', $this->t0->modify('+2 days'));

        $tipos = array_map(static fn (Evento $e): TipoEvento => $e->tipo, $auditoria->eventosDe('s-1'));
        self::assertSame([TipoEvento::Solicitada, TipoEvento::Verificada, TipoEvento::Revocada], $tipos);
        self::assertSame(Estado::Revocada, $registro->porId('s-1')?->estado());
        self::assertSame('revisor-9', $auditoria->eventosDe('s-1')[1]->actor);
    }

    public function testRechazarDejaSuEvento(): void
    {
        [$gestion, , $auditoria] = $this->enMemoria();
        $gestion->solicitar('s-2', 2, Solicitante::Apoderado, Motivo::PrivacidadPersonal, 'a', $this->t0);

        $gestion->rechazar('s-2', RazonRechazo::NoCorresponde, 'revisor-1', $this->t0);

        self::assertSame(TipoEvento::Rechazada, $auditoria->eventosDe('s-2')[1]->tipo);
    }

    public function testUnaTransicionInvalidaNoDejaEvento(): void
    {
        [$gestion, , $auditoria] = $this->enMemoria();
        $gestion->solicitar('s-3', 3, Solicitante::Persona, Motivo::PrivacidadPersonal, 'a', $this->t0);

        try {
            $gestion->revocar('s-3', 'revisor-1', $this->t0); // pendiente: no se revoca
            self::fail('Debía fallar.');
        } catch (DomainException) {
            // esperado
        }

        self::assertCount(1, $auditoria->eventosDe('s-3'));
    }

    public function testSolicitudInexistenteEsUnError(): void
    {
        [$gestion] = $this->enMemoria();

        $this->expectException(DomainException::class);
        $gestion->verificar('no-existe', 'Cédula.', 'revisor-1', $this->t0);
    }

    public function testNoSePisaUnaSolicitudConElMismoId(): void
    {
        [$gestion, $registro] = $this->enMemoria();
        $gestion->solicitar('s-4', 4, Solicitante::Persona, Motivo::PrivacidadPersonal, 'a', $this->t0);

        try {
            $gestion->solicitar('s-4', 99, Solicitante::Persona, Motivo::PrivacidadPersonal, 'b', $this->t0);
            self::fail('Debía fallar.');
        } catch (DomainException) {
            // esperado
        }

        self::assertSame(4, $registro->porId('s-4')?->personaId());
    }
}

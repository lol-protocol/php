<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Estado;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\TestCase;

/** Cada transición deja la solicitud coherente y copia solo lo que cambia. */
final class ExclusionCopiaTest extends TestCase
{
    use ConSolicitudes;

    public function testCadaTransicionDejaElEstadoCoherente(): void
    {
        $activa = $this->pendiente()->verificar('Cédula.', $this->t0);
        $revocada = $activa->revocar($this->t0->modify('+1 day'));
        $rechazada = $this->pendiente()->rechazar(RazonRechazo::NoCorresponde, $this->t0);

        self::assertSame(['Cédula.', null], [$activa->prueba(), $activa->razon()]);
        self::assertSame(['Cédula.', null], [$revocada->prueba(), $revocada->razon()], 'Revocar conserva la prueba.');
        self::assertSame([null, RazonRechazo::NoCorresponde], [$rechazada->prueba(), $rechazada->razon()]);
        self::assertSame([null, null], [$this->pendiente()->prueba(), $this->pendiente()->razon()]);
    }

    public function testConLoQueCambiaDeCopiaSoloLoQueUnaTransicionCambia(): void
    {
        $guardada = $this->pendiente('s-1', 1, Motivo::Seguridad, Solicitante::Persona);
        // Otra solicitud distinta en todo, ya verificada: de ella solo debe tomarse lo que cambia una transición.
        $otra = Exclusion::solicitar('s-OTRA', 99, Solicitante::Apoderado, Motivo::Otro, $this->t0->modify('-3 days'))
            ->verificar('Cédula.', $this->t0->modify('+1 day'));

        $resultado = $guardada->conLoQueCambiaDe($otra);

        self::assertSame(['s-1', 1, Solicitante::Persona, Motivo::Seguridad], [$resultado->id(), $resultado->personaId(), $resultado->solicitante(), $resultado->motivo()]);
        self::assertEquals($guardada->creadaEn(), $resultado->creadaEn(), 'La fecha de alta no cambia.');
        self::assertSame([Estado::Activa, 'Cédula.', null], [$resultado->estado(), $resultado->prueba(), $resultado->razon()]);
        self::assertEquals($otra->cambiadaEn(), $resultado->cambiadaEn());
    }
}

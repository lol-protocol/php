<?php

declare(strict_types=1);

namespace Tests;

use DateTimeImmutable;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\Attributes\Before;

/**
 * Lo que repetían las clases de prueba: un instante fijo y la manera de armar una solicitud. Las pruebas de
 * Exclusion::solicitar() siguen llamándola directo, porque es justo lo que verifican; el resto de las
 * pruebas solo necesita «una solicitud pendiente» y dice, de sus datos, los que le importan.
 */
trait ConSolicitudes
{
    private DateTimeImmutable $t0;

    #[Before]
    protected function fijarElTiempo(): void
    {
        $this->t0 = new DateTimeImmutable('2026-01-10 10:00:00+00');
    }

    private function pendiente(
        string $id = 's-1',
        string $persona = 'p-1',
        Motivo $motivo = Motivo::Otro,
        Solicitante $solicitante = Solicitante::Persona,
    ): Exclusion {
        return Exclusion::solicitar($id, $persona, $solicitante, $motivo, $this->t0);
    }

    /** Una solicitud ya verificada: la que oculta a la persona. */
    private function activa(string $id = 's-1', string $persona = 'p-1', Motivo $motivo = Motivo::Otro): Exclusion
    {
        return $this->pendiente($id, $persona, $motivo)->verificar('Cédula.', $this->t0);
    }
}

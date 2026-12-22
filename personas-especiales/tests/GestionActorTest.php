<?php

declare(strict_types=1);

namespace Tests;

use InvalidArgumentException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\TestCase;

/** El actor de cada cambio: no puede ser vacío ni inválido, y sin actor no hay cambio. */
final class GestionActorTest extends TestCase
{
    use ConGestionEnMemoria;

    public function testElActorNoPuedeEstarVacio(): void
    {
        [$gestion] = $this->enMemoria();

        $this->expectException(InvalidArgumentException::class);
        $gestion->solicitar('s-5', 5, Solicitante::Persona, Motivo::PrivacidadPersonal, '  ', $this->t0);
    }

    public function testUnActorInvalidoNoDejaUnaSolicitudSinSuEventoNiAunSinPdo(): void
    {
        [$gestion, $registro, $auditoria] = $this->enMemoria();

        try {
            $gestion->solicitar('s-1', 1, Solicitante::Persona, Motivo::Otro, "  ", $this->t0);
            self::fail('Debía fallar.');
        } catch (InvalidArgumentException) {
            // esperado
        }

        self::assertNull($registro->porId('s-1'));
        self::assertSame([], $auditoria->eventosDe('s-1'));
    }

    public function testUnActorInvalidoNoCambiaElEstadoSinSuEventoNiAunSinPdo(): void
    {
        [$gestion, $registro, $auditoria] = $this->enMemoria();
        $gestion->solicitar('s-1', 1, Solicitante::Persona, Motivo::Otro, 'a', $this->t0);

        foreach (["", "dos\nlíneas", "con\0nul"] as $actorMalo) {
            try {
                $gestion->verificar('s-1', 'Cédula.', $actorMalo, $this->t0);
                self::fail('Debía fallar.');
            } catch (InvalidArgumentException) {
                // esperado
            }
        }

        self::assertSame(Estado::Pendiente, $registro->porId('s-1')?->estado());
        self::assertCount(1, $auditoria->eventosDe('s-1')); // solo el de «solicitada»
    }
}

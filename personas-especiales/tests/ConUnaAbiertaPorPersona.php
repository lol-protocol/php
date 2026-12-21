<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\RegistroExclusiones;

/**
 * Lo que los dos registros (el de memoria y el de PostgreSQL) deben cumplir igual: una sola solicitud abierta
 * (pendiente o activa) por persona. Quien lo usa da el registro y trae `ConSolicitudes`.
 */
trait ConUnaAbiertaPorPersona
{
    abstract private function registroParaUnaAbierta(): RegistroExclusiones;

    public function testNoHayDosAbiertasParaLaMismaPersonaPeroSiOtraSiLaAnteriorSeCerro(): void
    {
        $registro = $this->registroParaUnaAbierta();
        $registro->insertar($this->pendiente('s-1', 7));

        foreach (['pendiente' => $this->pendiente('s-2', 7), 'activa' => $this->activa('s-3', 7)] as $que => $otra) {
            try {
                $registro->insertar($otra);
                self::fail("Debía fallar: ya hay una pendiente ({$que}).");
            } catch (DomainException $e) {
                self::assertStringContainsString('ya tiene una solicitud abierta', $e->getMessage(), $que);
            }
            self::assertNull($registro->porId($otra->id()), "no se escribió ({$que})");
        }
        $registro->insertar($this->pendiente('s-4', 8));

        // Verificada sigue abierta; rechazada o revocada, no.
        $registro->actualizar($this->pendiente('s-1', 7)->verificar('Cédula.', $this->t0), Estado::Pendiente);
        try {
            $registro->insertar($this->pendiente('s-5', 7));
            self::fail('Debía fallar: la otra está en vigor.');
        } catch (DomainException) {
            // esperado
        }
        $registro->actualizar($registro->porId('s-1')?->revocar($this->t0) ?? self::fail('s-1'), Estado::Activa);
        $registro->insertar($this->pendiente('s-6', 7));
        $registro->actualizar($this->pendiente('s-6', 7)->rechazar(RazonRechazo::Otra, $this->t0), Estado::Pendiente);
        $registro->insertar($this->pendiente('s-7', 7));

        self::assertSame(Estado::Pendiente, $registro->porId('s-7')?->estado());
    }
}

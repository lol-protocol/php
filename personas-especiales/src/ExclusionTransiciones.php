<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DateTimeImmutable;

/**
 * Las tres transiciones de una solicitud: verificar (pendiente -> activa), rechazar (pendiente -> rechazada) y
 * revocar (activa -> revocada). Cada una comprueba el estado de origen y devuelve la solicitud siguiente. Es parte
 * de Exclusion (sus campos y los métodos de ExclusionCopia): solo tiene los métodos.
 */
trait ExclusionTransiciones
{
    /** Pendiente -> activa. Sin prueba de quien pide, no se activa. */
    public function verificar(string $prueba, DateTimeImmutable $ahora): self
    {
        $this->exigir(Estado::Pendiente, 'verificar');
        $prueba = Reglas::prueba($prueba, 'prueba');

        return $this->con(Estado::Activa, $prueba, null, $ahora);
    }

    /** Pendiente -> rechazada. La razón es de una lista cerrada y queda en su propia columna para que se pueda revisar. */
    public function rechazar(RazonRechazo $razon, DateTimeImmutable $ahora): self
    {
        $this->exigir(Estado::Pendiente, 'rechazar');

        return $this->con(Estado::Rechazada, null, $razon, $ahora);
    }

    /** Activa -> revocada: la persona o su familia pide que se deje de aplicar. */
    public function revocar(DateTimeImmutable $ahora): self
    {
        $this->exigir(Estado::Activa, 'revocar');

        return $this->con(Estado::Revocada, $this->prueba, null, $ahora);
    }
}

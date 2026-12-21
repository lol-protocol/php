<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

/**
 * Cómo una solicitud inmutable pasa a la siguiente: comprobar el estado de origen, que el tiempo no vaya hacia atrás y
 * armar la copia con lo único que una transición cambia. Es parte de Exclusion (sus campos): solo tiene los métodos.
 */
trait ExclusionCopia
{
    /**
     * Esta misma solicitud con lo único que una transición cambia, tomado de $otra: el estado, la prueba o la
     * razón, y cuándo. La persona, quién pide, el motivo y la fecha de alta no se tocan. Lo usa un registro
     * al guardar el resultado de una transición; el de PostgreSQL lo hace con las columnas CAMBIABLES.
     */
    public function conLoQueCambiaDe(self $otra): self
    {
        return $this->copiaCon($otra->estado, $otra->prueba, $otra->razon, $otra->cambiadaEn);
    }

    private function exigir(Estado $esperado, string $accion): void
    {
        if ($this->estado !== $esperado) {
            throw new DomainException(
                "No se puede {$accion} una exclusión en estado {$this->estado->value}."
            );
        }
    }

    private function con(Estado $estado, ?string $prueba, ?RazonRechazo $razon, DateTimeImmutable $ahora): self
    {
        if ($ahora < $this->cambiadaEn) {
            throw new InvalidArgumentException('La transición es anterior al último cambio.');
        }

        return $this->copiaCon($estado, $prueba, $razon, $ahora);
    }

    /** La única manera de armar la siguiente versión de esta solicitud: todo igual, salvo lo que una transición cambia. */
    private function copiaCon(Estado $estado, ?string $prueba, ?RazonRechazo $razon, DateTimeImmutable $cambiadaEn): self
    {
        return new self(
            $this->id,
            $this->personaId,
            $this->solicitante,
            $this->motivo,
            $prueba,
            $razon,
            $estado,
            $this->creadaEn,
            $cambiadaEn,
        );
    }
}

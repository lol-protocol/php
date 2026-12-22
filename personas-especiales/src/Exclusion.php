<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Una solicitud para que una persona no sea conectada ni mostrada en la
 * plataforma. Inmutable: cada transición devuelve una instancia nueva.
 *
 * Las entradas inválidas lanzan InvalidArgumentException; una transición que
 * no corresponde al estado actual lanza DomainException.
 */
final class Exclusion
{
    /** Largo máximo del id de la solicitud; es también el del CHECK de la base. */
    public const ID_MAX = 64;

    /** Largo máximo de la prueba. */
    public const PRUEBA_MAX = 1000;

    use ExclusionLecturas;
    use ExclusionCopia;

    private function __construct(
        private string $id,
        private int $personaId,
        private Solicitante $solicitante,
        private Motivo $motivo,
        private ?string $prueba,
        private ?RazonRechazo $razon,
        private Estado $estado,
        private DateTimeImmutable $creadaEn,
        private DateTimeImmutable $cambiadaEn,
    ) {
    }

    public static function solicitar(
        string $id,
        int $personaId,
        Solicitante $solicitante,
        Motivo $motivo,
        DateTimeImmutable $ahora,
    ): self {
        return new self(
            Reglas::identificador($id, 'id'),
            Reglas::persona($personaId),
            $solicitante,
            $motivo,
            null,
            null,
            Estado::Pendiente,
            $ahora,
            $ahora,
        );
    }

    /** Reconstruye una solicitud guardada. Valida lo mismo que solicitar() y el estado. */
    public static function desde(
        string $id,
        int $personaId,
        string $solicitante,
        string $motivo,
        ?string $prueba,
        string $estado,
        DateTimeImmutable $creadaEn,
        DateTimeImmutable $cambiadaEn,
        ?string $razon = null,
    ): self {
        $sol = Reglas::deLaLista(Solicitante::class, $solicitante, 'Solicitante');
        $mot = Reglas::deLaLista(Motivo::class, $motivo, 'Motivo');
        $est = Reglas::deLaLista(Estado::class, $estado, 'Estado');
        if ($cambiadaEn < $creadaEn) {
            throw new InvalidArgumentException('cambiadaEn es anterior a creadaEn.');
        }
        $prueba = $prueba === null ? null : Reglas::prueba($prueba, 'prueba');
        $raz = $razon === null ? null : Reglas::deLaLista(RazonRechazo::class, $razon, 'Razón de rechazo');
        Reglas::coherente($est, $prueba, $raz);

        return new self(
            Reglas::identificador($id, 'id'),
            Reglas::persona($personaId),
            $sol,
            $mot,
            $prueba,
            $raz,
            $est,
            $creadaEn,
            $cambiadaEn,
        );
    }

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

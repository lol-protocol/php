<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DateTimeImmutable;

/**
 * Lo que una solicitud deja leer. Es parte de Exclusion (sus campos): solo tiene los métodos.
 */
trait ExclusionLecturas
{
    public function id(): string
    {
        return $this->id;
    }

    public function personaId(): int
    {
        return $this->personaId;
    }

    public function solicitante(): Solicitante
    {
        return $this->solicitante;
    }

    public function motivo(): Motivo
    {
        return $this->motivo;
    }

    /** La prueba con la que se verificó a quien pide (activa y revocada); null en los demás estados. */
    public function prueba(): ?string
    {
        return $this->prueba;
    }

    /** La razón del rechazo (solo en una rechazada); null en los demás estados. */
    public function razon(): ?RazonRechazo
    {
        return $this->razon;
    }

    public function estado(): Estado
    {
        return $this->estado;
    }

    /** Solo una exclusión activa le quita visibilidad a la persona. */
    public function estaActiva(): bool
    {
        return $this->estado === Estado::Activa;
    }

    public function creadaEn(): DateTimeImmutable
    {
        return $this->creadaEn;
    }

    public function cambiadaEn(): DateTimeImmutable
    {
        return $this->cambiadaEn;
    }
}

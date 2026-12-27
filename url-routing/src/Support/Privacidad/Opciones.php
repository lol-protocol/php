<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

/**
 * What a view of Privacidad was built with: the per-row variant and the two read-only settings.
 *
 * Part of App\Support\Privacidad (its constants and constructor): it only holds the methods.
 */
trait Opciones
{
    /**
     * The same view, with the per-persona checks written as one lookup each instead of EXISTS: cheaper when
     * only a page of personas is checked (see Causas::existePersona() and PersonaRepository::buscar()).
     */
    public function porFila(): self
    {
        return new self($this->ocultaVivas, $this->umbral, $this->umbralDefuncion, true);
    }

    public function ocultaVivas(): bool
    {
        return $this->ocultaVivas;
    }

    /** First day that counts as "born recently enough to be alive": births after it are presumed alive. */
    public function umbral(): string
    {
        return $this->umbral;
    }
}

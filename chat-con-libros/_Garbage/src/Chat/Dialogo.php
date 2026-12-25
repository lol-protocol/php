<?php

declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Libros\Libro;

/** Dos métodos de Dialogo. */
trait RetiradoDeDialogo
{
    public function libro(): Libro
    {
        return $this->conversador->libro();
    }

    /** @deprecated desde 2026-12: ni la web ni la terminal lo usan; miran si hay generador antes de armar el Dialogo. */
    public function iaActiva(): bool
    {
        return $this->generador !== null;
    }
}

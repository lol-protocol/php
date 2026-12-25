<?php

declare(strict_types=1);

namespace ChatLibros\Chat;

use ChatLibros\Libros\Libro;

/** Un método de Dialogo. */
trait RetiradoDeDialogo
{
    public function libro(): Libro
    {
        return $this->conversador->libro();
    }
}

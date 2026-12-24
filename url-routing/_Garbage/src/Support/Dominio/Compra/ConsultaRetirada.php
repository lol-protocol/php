<?php

declare(strict_types=1);

namespace App\Support\Dominio\Compra;

/** Consulta::estaVacio(): solo la llamaban las pruebas del carrito. */
trait RetiradoDeConsulta
{
    public function estaVacio(): bool
    {
        return $this->items() === [];
    }
}

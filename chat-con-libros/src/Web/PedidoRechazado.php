<?php
declare(strict_types=1);

namespace ChatLibros\Web;

/** Un pedido que la API no atiende: su código HTTP y lo que se le dice a la persona. */
final class PedidoRechazado extends \RuntimeException
{
    public function __construct(public readonly int $codigo, string $mensaje)
    {
        parent::__construct($mensaje);
    }
}

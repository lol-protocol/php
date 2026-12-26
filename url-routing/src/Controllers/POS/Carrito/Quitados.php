<?php

declare(strict_types=1);

namespace App\Controllers\POS\Carrito;

/**
 * Removing a line from the cart and emptying it.
 *
 * Part of App\Controllers\POS\CartController (its constants and state): it only holds the methods.
 */
trait Quitados
{
    /**
     * @param array<string, mixed> $params
     */
    public function quitar(array $params = []): string
    {
        return $this->conPost(function (): string {
            $this->carrito()->quitar($this->textoPost('sku'));

            return $this->redirigir('/c/');
        });
    }

    /**
     * @param array<string, mixed> $params
     */
    public function vaciar(array $params = []): string
    {
        return $this->conPost(function (): string {
            $this->carrito()->vaciar();

            return $this->redirigir('/c/');
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Support\Dominio\Compra;

/**
 * What the cart holds: its lines, their SKUs and the quantities.
 *
 * Part of App\Support\Dominio\Cart (its constants and state): it only holds the methods.
 */
trait Consulta
{
    /**
     * @return array<string, int> sku => cantidad. Ojo: PHP vuelve `int` toda clave que sea un número escrito
     *         («12345», un código de barras), así que el SKU de un foreach sobre esto no siempre es un string:
     *         para recorrer SKUs, skus().
     */
    public function items(): array
    {
        return $_SESSION['carrito'] ?? [];
    }

    /** @return list<string> los SKU del carrito, siempre como string (el que piden el catálogo y los métodos de esta clase) */
    public function skus(): array
    {
        return array_map('strval', array_keys($this->items()));
    }

    public function estaVacio(): bool
    {
        return $this->items() === [];
    }

    public function totalArticulos(): int
    {
        return array_sum($this->items());
    }

    public function cantidadDe(string $sku): int
    {
        return $this->items()[$sku] ?? 0;
    }
}

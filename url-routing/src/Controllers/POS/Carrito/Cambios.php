<?php

declare(strict_types=1);

namespace App\Controllers\POS\Carrito;

use App\Repositories\POS\ProductoRepository;
use App\Support\Dominio\Cart;

/**
 * Adding to and updating the quantity of a line of the cart (Quitados removes and empties).
 *
 * Part of App\Controllers\POS\CartController (its constants and state): it only holds the methods.
 */
trait Cambios
{
    /**
     * @param array<string, mixed> $params
     */
    public function agregar(array $params = []): string
    {
        $denegado = $this->exigirPost();
        if ($denegado !== null) {
            return $denegado;
        }

        $sku = $this->postString('sku');
        $cantidad = max(1, (int)$this->postString('cantidad', '1'));

        $repo = new ProductoRepository($this->db());
        $variante = $this->variante($repo, $sku);
        if ($variante === null || $variante['stock'] < 1) {
            return $this->handleBadRequest('Variante no disponible');
        }

        if (!$this->fijarCantidad($sku, $this->carrito()->cantidadDe($sku) + $cantidad, (int)$variante['stock'])) {
            return $this->handleBadRequest('El carrito ya tiene demasiados productos distintos');
        }

        return $this->redirect('/c/');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function actualizar(array $params = []): string
    {
        $denegado = $this->exigirPost();
        if ($denegado !== null) {
            return $denegado;
        }

        $sku = $this->postString('sku');
        $cantidad = $this->postString('cantidad');
        if (!ctype_digit($cantidad)) {
            return $this->handleBadRequest('Cantidad inválida');
        }

        $repo = new ProductoRepository($this->db());
        $variante = $this->variante($repo, $sku);
        if ($variante === null) {
            // Removed or deactivated since it was added; drop the line instead of erroring.
            $this->carrito()->quitar($sku);
            return $this->redirect('/c/');
        }

        if (!$this->fijarCantidad($sku, (int)$cantidad, (int)$variante['stock'])) {
            return $this->handleBadRequest('El carrito ya tiene demasiados productos distintos');
        }

        return $this->redirect('/c/');
    }

    /**
     * Leaves $sku with $deseado units, or as many as the stock and Cart::MAX_CANTIDAD allow, and says so when they are
     * fewer: a quantity that changes by itself on the way to the checkout is a surprise. False, changing nothing, when the
     * cart takes no more lines. ($deseado is a float when adding to a line goes past the largest int.)
     */
    private function fijarCantidad(string $sku, int|float $deseado, int $stock): bool
    {
        $carrito = $this->carrito();
        if (!$carrito->actualizar($sku, (int)min($deseado, $stock))) {
            return false;
        }
        $queda = $carrito->cantidadDe($sku);
        if ($queda < $deseado) {
            $this->flash("Quedan {$queda} en el carrito, menos de lo pedido: "
                . ($queda < $stock ? 'el máximo por producto es ' . Cart::MAX_CANTIDAD . '.' : 'no hay suficiente stock.'));
        }

        return true;
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\POS\Carrito;

use App\Repositories\POS\ProductoRepository;

/**
 * Adding to, updating, removing from and emptying the cart.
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

        $carrito = $this->carrito();
        $deseado = $carrito->cantidadDe($sku) + $cantidad;
        $final = min($deseado, $variante['stock']);

        if (!$carrito->actualizar($sku, $final)) {
            return $this->handleBadRequest('El carrito ya tiene demasiados productos distintos');
        }

        if ($final < $deseado) {
            $this->flash('Se agregó menos de lo pedido: no hay suficiente stock.');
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
        $cantidadRaw = $this->postString('cantidad');
        if (!ctype_digit($cantidadRaw)) {
            return $this->handleBadRequest('Cantidad inválida');
        }
        $cantidad = (int)$cantidadRaw;

        $repo = new ProductoRepository($this->db());
        $variante = $this->variante($repo, $sku);
        if ($variante === null) {
            // Removed or deactivated since it was added; drop the line instead of erroring.
            $this->carrito()->quitar($sku);
            return $this->redirect('/c/');
        }

        $this->carrito()->actualizar($sku, min($cantidad, $variante['stock']));

        return $this->redirect('/c/');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function quitar(array $params = []): string
    {
        $denegado = $this->exigirPost();
        if ($denegado !== null) {
            return $denegado;
        }

        $this->carrito()->quitar($this->postString('sku'));

        return $this->redirect('/c/');
    }

    /**
     * @param array<string, mixed> $params
     */
    public function vaciar(array $params = []): string
    {
        $denegado = $this->exigirPost();
        if ($denegado !== null) {
            return $denegado;
        }

        $this->carrito()->vaciar();

        return $this->redirect('/c/');
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\POS;

use App\Controllers\BaseController;
use App\Controllers\POS\Carrito\Cambios;
use App\Controllers\POS\Carrito\Quitados;
use App\Repositories\POS\ProductoRepository;
use App\Support\Dominio\Cart;

/** /c/ — the cart lives in the session: there are no user accounts, so it's tied to the browser, not an account. */
class CartController extends BaseController
{
    use Cambios;
    use Quitados;

    private function carrito(): Cart
    {
        return new Cart();
    }

    /**
     * A variant usable for buying: exists and is active; null otherwise.
     *
     * @return array<string, mixed>|null
     */
    private function variante(ProductoRepository $repo, string $sku): ?array
    {
        $variante = $repo->variantePorSku($sku);
        return ($variante === null || !$variante['activo']) ? null : $variante;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function show(array $params = []): string
    {
        $carrito = $this->carrito();
        [$lineas, $totales] = $carrito->revisar(
            (new ProductoRepository($this->db()))->variantesPorSkus($carrito->skus())
        );

        return view('pos/cart/show', ['lineas' => $lineas, 'totales' => $totales]);
    }
}

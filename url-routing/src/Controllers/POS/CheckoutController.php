<?php

declare(strict_types=1);

namespace App\Controllers\POS;

use App\Controllers\BaseController;
use App\Controllers\POS\Checkout\Confirmacion;
use App\Controllers\POS\Checkout\Pasos;
use App\Repositories\POS\ProductoRepository;
use App\Support\Dominio\Cart;

/**
 * /p/ — the purchase: summary (/p/), shipping address (/p/1/), payment
 * (/p/2/) and confirmation (/p/3/), whose POST places the order. Like the
 * cart, it lives in the session: there are no user accounts. Payment isn't taken
 * online: an order starts 'pendiente' until the shop confirms it was paid.
 */
class CheckoutController extends BaseController
{
    use Pasos;
    use Confirmacion;

    /** The shipping address is free text: these bound it. */
    private const DIRECCION_MIN = 10;
    private const DIRECCION_MAX = 500;

    /** Orders placed from this session: they can be opened from it without being the owner (see OrderController). */
    public const SESION_ORDENES = 'ordenes';

    /**
     * The cart checked against the catalog, or the redirect that sends the
     * buyer back to it: when it is empty, or mixes currencies (an order has one).
     *
     * @return array{list<array>, string, int}|string [lineas, moneda, total] or a response
     */
    private function resumen(): array|string
    {
        $carrito = new Cart();
        [$lineas, $totales] = $carrito->revisar(
            (new ProductoRepository($this->db()))->variantesPorSkus($carrito->skus())
        );

        if ($lineas === []) {
            return $this->redirigirConAviso('Tu carrito está vacío.', '/c/');
        }
        if (count($totales) > 1) {
            return $this->redirigirConAviso('Tu carrito tiene productos en distintas monedas: paga cada moneda por separado.', '/c/');
        }

        return [$lineas, (string)array_key_first($totales), (int)reset($totales)];
    }

    /**
     * The summary plus the shipping address, or the redirect that sends the buyer back
     * to the step they skipped (the cart, or the address form).
     *
     * @return array{list<array>, string, int, string}|string [lineas, moneda, total, direccion] or a response
     */
    private function resumenConDireccion(): array|string
    {
        $resumen = $this->resumen();
        if (is_string($resumen)) {
            return $resumen;
        }
        $direccion = self::direccion();
        if ($direccion === null) {
            return $this->redirigirConAviso('Primero indica a dónde enviamos tu compra.', '/p/1/');
        }

        return [...$resumen, $direccion];
    }

    private static function direccion(): ?string
    {
        $direccion = $_SESSION['envio'] ?? null;
        return is_string($direccion) ? $direccion : null;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function index(array $params = []): string
    {
        $resumen = $this->resumen();
        if (is_string($resumen)) {
            return $resumen;
        }
        [$lineas, $moneda, $total] = $resumen;

        return view('pos/checkout/index', ['lineas' => $lineas, 'moneda' => $moneda, 'total' => $total]);
    }
}

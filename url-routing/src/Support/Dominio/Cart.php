<?php

declare(strict_types=1);

namespace App\Support\Dominio;

use App\Support\Dominio\Compra\Consulta;
use App\Support\Seguridad\SessionManager;

/**
 * The shopping cart lives in the session, not the database: there's no
 * login, so it's tied to the browser, not an account.
 */
final class Cart
{
    use Consulta;

    /** Units of one SKU; actualizar() keeps this many when asked for more. */
    public const MAX_CANTIDAD = 99;

    /** Distinct SKU lines; a cart with lots of different products stops growing instead of becoming unusable. */
    public const MAX_LINEAS = 20;

    /**
     * Sets the absolute quantity for a SKU; 0 or less removes it.
     * Returns false, without changing anything, if this would add a new line
     * past MAX_LINEAS (updating an existing line is always allowed).
     */
    public function actualizar(string $sku, int $cantidad): bool
    {
        if ($cantidad <= 0) {
            $this->quitar($sku);
            return true;
        }

        if (!isset($_SESSION['carrito'][$sku]) && count($this->items()) >= self::MAX_LINEAS) {
            return false;
        }

        SessionManager::getInstance()->asegurarIniciada();
        $_SESSION['carrito'][$sku] = min($cantidad, self::MAX_CANTIDAD);
        return true;
    }

    /**
     * The cart checked against the catalog ($variantes: sku => variant row, as
     * ProductoRepository::variantesPorSkus() returns them): a line whose
     * product was removed or deactivated leaves the cart, and one above the
     * current stock is cut down to it (and kept that way). Returns the lines
     * that can be bought, each variant row plus `cantidad` and
     * `subtotal_centavos`, and one total per currency: adding centavos of
     * different currencies is meaningless.
     *
     * @param array<string, array<string, mixed>> $variantes
     * @return array{list<array<string, mixed>>, array<string, int>} [lineas, totales]
     */
    public function revisar(array $variantes): array
    {
        $lineas = [];
        $totales = [];

        foreach ($this->items() as $sku => $cantidad) {
            $sku = (string)$sku;
            $variante = $variantes[$sku] ?? null;
            if ($variante === null || !$variante['activo']) {
                $this->quitar($sku);
                continue;
            }

            if ($cantidad > $variante['stock']) {
                $this->actualizar($sku, (int)$variante['stock']);
                $cantidad = $this->cantidadDe($sku);
                if ($cantidad === 0) {
                    continue;
                }
            }

            $subtotal = $variante['precio_centavos'] * $cantidad;
            $totales[$variante['moneda']] = ($totales[$variante['moneda']] ?? 0) + $subtotal;
            $lineas[] = ['cantidad' => $cantidad, 'subtotal_centavos' => $subtotal] + $variante;
        }

        return [$lineas, $totales];
    }

    public function quitar(string $sku): void
    {
        SessionManager::getInstance()->asegurarIniciada();
        unset($_SESSION['carrito'][$sku]);
    }

    public function vaciar(): void
    {
        SessionManager::getInstance()->asegurarIniciada();
        $_SESSION['carrito'] = [];
    }
}

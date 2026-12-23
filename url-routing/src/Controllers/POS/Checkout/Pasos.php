<?php

declare(strict_types=1);

namespace App\Controllers\POS\Checkout;

use App\Support\Seguridad\SessionManager;

/**
 * The steps after the cart: shipping and payment (Confirmacion places the order).
 *
 * Part of App\Controllers\POS\CheckoutController (its constants and state): it only holds the methods.
 */
trait Pasos
{
    /**
     * @param array<string, mixed> $params
     */
    public function shipping(array $params = []): string
    {
        $denegado = $this->exigirMetodo('GET', 'HEAD', 'POST');
        if ($denegado !== null) {
            return $denegado;
        }
        $resumen = $this->resumen();
        if (is_string($resumen)) {
            return $resumen;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrfToken()) {
                return $this->handleForbidden();
            }
            $direccion = trim((string)preg_replace('/\s+/u', ' ', $this->postString('direccion')));
            $largo = mb_strlen($direccion);
            if (!mb_check_encoding($direccion, 'UTF-8') || $largo < self::DIRECCION_MIN || $largo > self::DIRECCION_MAX) {
                return $this->handleBadRequest('La dirección debe tener entre ' . self::DIRECCION_MIN . ' y ' . self::DIRECCION_MAX . ' caracteres');
            }

            SessionManager::getInstance()->ensureStarted();
            $_SESSION['envio'] = $direccion;
            return $this->redirect('/p/2/');
        }

        return view('pos/checkout/shipping', ['direccion' => self::direccion() ?? '']);
    }

    /**
     * @param array<string, mixed> $params
     */
    public function payment(array $params = []): string
    {
        $resumen = $this->resumen();
        if (is_string($resumen)) {
            return $resumen;
        }
        if (self::direccion() === null) {
            $this->flash('Primero indica a dónde enviamos tu compra.');
            return $this->redirect('/p/1/');
        }

        return view('pos/checkout/payment');
    }
}

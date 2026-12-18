<?php

declare(strict_types=1);

namespace App\Controllers\POS\Checkout;

use App\Repositories\POS\OrdenRepository;
use App\Repositories\POS\SinStock;
use App\Support\Dominio\Cart;
use App\Support\Seguridad\SessionManager;

/**
 * The steps after the cart: shipping, payment and confirmation.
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

    /**
     * @param array<string, mixed> $params
     */
    public function confirm(array $params = []): string
    {
        $denegado = $this->exigirMetodo('GET', 'HEAD', 'POST');
        if ($denegado !== null) {
            return $denegado;
        }
        $resumen = $this->resumen();
        if (is_string($resumen)) {
            return $resumen;
        }
        $direccion = self::direccion();
        if ($direccion === null) {
            $this->flash('Primero indica a dónde enviamos tu compra.');
            return $this->redirect('/p/1/');
        }
        [$lineas, $moneda, $total] = $resumen;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return view('pos/checkout/confirm', ['lineas' => $lineas, 'moneda' => $moneda, 'total' => $total, 'direccion' => $direccion]);
        }

        if (!$this->validateCsrfToken()) {
            return $this->handleForbidden();
        }

        $carrito = new Cart();
        try {
            $orden = (new OrdenRepository($this->db()))->crear($carrito->items(), $direccion, self::DEFAULT_USER_ID);
        } catch (SinStock $e) {
            $this->flash("Ya no queda stock suficiente de {$e->nombre}: revisa tu carrito.");
            return $this->redirect('/c/');
        }

        $carrito->vaciar();
        SessionManager::getInstance()->ensureStarted();
        unset($_SESSION['envio']);
        $_SESSION[self::SESION_ORDENES][] = $orden['codigo'];
        $this->flash('¡Gracias! Recibimos tu orden. Guarda este enlace para seguirla.');

        return $this->redirect(enlace('orden', $orden['codigo']));
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\POS\Checkout;

use App\Repositories\POS\OrdenRepository;
use App\Repositories\POS\SinStock;
use App\Support\Dominio\Cart;
use App\Support\Seguridad\SessionManager;

/**
 * The last step: show the summary and, on POST, place the order.
 *
 * Part of App\Controllers\POS\CheckoutController (its constants and state): it only holds the method.
 */
trait Confirmacion
{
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

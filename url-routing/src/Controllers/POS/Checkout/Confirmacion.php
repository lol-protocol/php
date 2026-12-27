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
        $denegado = $this->exigirMetodoDeFormulario();
        if ($denegado !== null) {
            return $denegado;
        }
        $resumen = $this->resumenConDireccion();
        if (is_string($resumen)) {
            return $resumen;
        }
        [$lineas, $moneda, $total, $direccion] = $resumen;

        $sinEnviar = $this->paginaSinEnviar(static fn(): string => view(
            'pos/checkout/confirm',
            ['lineas' => $lineas, 'moneda' => $moneda, 'total' => $total, 'direccion' => $direccion]
        ));
        if ($sinEnviar !== null) {
            return $sinEnviar;
        }

        $carrito = new Cart();
        try {
            $orden = (new OrdenRepository($this->db()))->crear($carrito->items(), $direccion, self::DEFAULT_USER_ID);
        } catch (SinStock $e) {
            return $this->redirigirConAviso("Ya no queda stock suficiente de {$e->nombre}: revisa tu carrito.", '/c/');
        }

        $carrito->vaciar();
        SessionManager::getInstance()->asegurarIniciada();
        unset($_SESSION['envio']);
        $_SESSION[self::SESION_ORDENES][] = $orden['codigo'];
        return $this->redirigirConAviso('¡Gracias! Recibimos tu orden. Guarda este enlace para seguirla.', enlace('orden', $orden['codigo']));
    }
}

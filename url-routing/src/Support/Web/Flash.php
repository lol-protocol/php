<?php

declare(strict_types=1);

namespace App\Support\Web;

use App\Support\Seguridad\SessionManager;

/** One-shot message stored in the session: set after a redirect, read and cleared by the next page render. */
final class Flash
{
    public function guardar(string $mensaje): void
    {
        SessionManager::getInstance()->asegurarIniciada();
        $_SESSION['flash'] = $mensaje;
    }

    public function consumir(): ?string
    {
        $mensaje = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $mensaje;
    }
}

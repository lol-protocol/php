<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Privacidad;

/** Who is asking: the owner (see AccessPolicy) or a visitor, and what each may see. */
trait ConPropietario
{
    /** Whether this request is the owner's (see AccessPolicy). */
    protected function esPropietario(): bool
    {
        return AccessPolicy::esPropietario();
    }

    /**
     * The three ways a controller can gate an action to the owner, all built on this one:
     * `soloPropietario()` wraps it with $ocultar = true (404, hides the page) and
     * `pedirPropietario()` with $ocultar = false (401, asks for the token). Call this one
     * directly only when the action needs to branch on more than "run or refuse" (see
     * PersonaController::viva() and CartController, which also check the HTTP method or CSRF).
     *
     * Null when the owner is asking; otherwise the response that refuses:
     * a 404 that hides the page ($ocultar, for private data whose existence
     * must not be confirmed) or a 401 that asks the browser for the token.
     */
    protected function exigirPropietario(bool $ocultar = true): ?string
    {
        if (!AccessPolicy::esPropietario()) {
            return $ocultar ? AccessPolicy::ocultar() : AccessPolicy::pedirCredenciales();
        }

        AccessPolicy::recordar();
        AccessPolicy::marcarPrivada();
        return null;
    }

    /**
     * What this request may see about living people: everything for the owner,
     * a visitor's view otherwise. The owner's page differs from the visitor's
     * at the same URL, so no shared cache may keep it.
     */
    protected function privacidad(): Privacidad
    {
        $privacidad = Privacidad::paraSolicitud();
        if (!$privacidad->ocultaVivas()) {
            // The owner browsing public pages is activity too: only private pages used to count, and
            // the session could run out an hour after the last one while the owner kept reading.
            AccessPolicy::renovar();
            AccessPolicy::marcarPrivada();
        }

        return $privacidad;
    }

    /**
     * The 404 text for the account area when the fixed user does not exist. Only the owner reaches
     * it (she has already proved who she is), so it can say what is missing: on a new database
     * /0/ would otherwise answer 404 to the right credentials and look like a wrong token.
     */
    protected function sinUsuario(): string
    {
        return 'No existe el usuario ' . self::DEFAULT_USER_ID . ' de esta base de datos (ver docs/DESPLIEGUE.md, paso 4)';
    }

    /** Runs $accion only for the owner; anyone else gets a 404, as if the page did not exist. */
    protected function soloPropietario(callable $accion): string
    {
        return $this->exigirPropietario() ?? (string)$accion();
    }

    /** Runs $accion only for the owner; anyone else is asked to log in (401). */
    protected function pedirPropietario(callable $accion): string
    {
        return $this->exigirPropietario(ocultar: false) ?? (string)$accion();
    }
}

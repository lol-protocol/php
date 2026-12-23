<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Support\Nucleo\ServiceLocator;

/** Lo que comparte toda URL que recibe un formulario: el método, la ficha CSRF y, si aún no se envía, la página que lo muestra. */
trait ConFormulario
{
    protected function validateCsrfToken(): bool
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        // is_string: "csrf_token[]=x" arrives as an array and must be a 403, not a TypeError.
        if (is_string($token) && ServiceLocator::getInstance()->getSessionManager()->validateCsrfToken($token)) {
            return true;
        }

        http_response_code(403);
        return false;
    }

    protected function getCsrfToken(): string
    {
        return ServiceLocator::getInstance()->getSessionManager()->setCsrfToken();
    }

    /** exigirMetodo() para la URL de un formulario: se ve con GET (o HEAD) y se envía con POST. */
    protected function exigirMetodoDeFormulario(): ?string
    {
        return $this->exigirMetodo('GET', 'HEAD', 'POST');
    }

    /**
     * For a URL that shows a form on GET and receives it on POST: null when it was sent with a valid CSRF token;
     * otherwise the answer, which is the page ($pagina draws it) or the 403 that refuses it.
     *
     * @param callable(): string $pagina
     */
    protected function paginaSinEnviar(callable $pagina): ?string
    {
        if (!$this->esPost()) {
            return $pagina();
        }

        return $this->validateCsrfToken() ? null : $this->handleForbidden();
    }

    /** Null when this request is a POST with a valid CSRF token; otherwise the 405 or 403 that refuses it. */
    protected function exigirPost(): ?string
    {
        return $this->exigirMetodo('POST') ?? ($this->validateCsrfToken() ? null : $this->handleForbidden());
    }

    /**
     * Runs $accion only for a POST with a valid CSRF token; otherwise the answer is the 405 or the 403 of exigirPost().
     *
     * @param callable(): string $accion
     */
    protected function conPost(callable $accion): string
    {
        return $this->exigirPost() ?? $accion();
    }

    /** Null when the owner asks for the URL of a form of theirs; otherwise the 405 of another method or the 401 asking for the token. */
    protected function exigirFormularioDelPropietario(): ?string
    {
        return $this->exigirMetodoDeFormulario() ?? $this->exigirPropietario(ocultar: false);
    }
}

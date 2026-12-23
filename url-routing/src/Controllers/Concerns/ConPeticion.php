<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Support\Web\ErrorPage;
use App\Support\Web\Flash;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Nucleo\Textos;

/** What a request carries and must prove: CSRF token, ids, POST fields, the HTTP method, flash messages. */
trait ConPeticion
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

    protected function validateId(mixed $id): string|null
    {
        if (!isset($id) || !ctype_digit((string)$id)) {
            http_response_code(400);
            return null;
        }
        return (string)$id;
    }

    /** A POST field as a string; '' (or $default) when missing or sent as an array ("sku[]=x"). */
    protected function postString(string $name, string $default = ''): string
    {
        $value = $_POST[$name] ?? $default;
        return is_string($value) ? $value : $default;
    }

    /** A one-shot message shown on the next page the user lands on (e.g. after a redirect). */
    protected function flash(string $mensaje): void
    {
        (new Flash())->set($mensaje);
    }

    /** Whether this request is a POST (a form being sent, not a page being asked for). */
    protected function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** The path this request asked for, without the query string. */
    protected function rutaPedida(): string
    {
        return (string)strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    }

    /** Null when this request's method is one of $permitidos; otherwise a 405 that names them (Allow). */
    protected function exigirMetodo(string ...$permitidos): ?string
    {
        if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', $permitidos, true)) {
            return null;
        }

        header('Allow: ' . implode(', ', $permitidos));
        return ErrorPage::page(405, Textos::t('error.405'));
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
}

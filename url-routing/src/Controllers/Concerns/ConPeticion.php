<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Support\Web\ErrorPage;
use App\Support\Web\Flash;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Nucleo\Textos;

/** What a request carries: ids, POST fields, the HTTP method, flash messages (the forms are ConFormulario's). */
trait ConPeticion
{
    protected function validateId(mixed $id): string|null
    {
        if (!isset($id) || !ctype_digit((string)$id)) {
            http_response_code(400);
            return null;
        }
        return (string)$id;
    }

    /**
     * The first segment after the letter of a reserved URL (/r/{id}/, /e/{token}/...), '' when there is none.
     *
     * @param array<string, mixed> $params
     */
    protected static function primerSegmento(array $params): string
    {
        return (string)($params['ruta'][0] ?? '');
    }

    /** The type an id belongs to by its shape (persona, suceso...), null when no type has it. It does not say that it exists. */
    protected static function tipoDeId(string $id): ?string
    {
        return ServiceLocator::getInstance()->enrutador()->typeForId($id);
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
        (new Flash())->guardar($mensaje);
    }

    /** Whether this request is a POST (a form being sent, not a page being asked for). */
    protected function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /**
     * The ids of a list of checkboxes («personas[]»), without repeats; anything that is not an id is left out.
     *
     * @return list<int>
     */
    protected function postIds(string $name): array
    {
        $valores = is_array($_POST[$name] ?? null) ? $_POST[$name] : [];

        return array_values(array_unique(array_map(intval(...), array_filter(
            $valores,
            static fn(mixed $valor): bool => is_string($valor) && ctype_digit($valor) && strlen($valor) <= 18
        ))));
    }

    /** A text of the query string, cut to 255 characters; '' when missing or sent as an array, null when it is not UTF-8. */
    protected function getString(string $name): ?string
    {
        $valor = is_string($_GET[$name] ?? null) ? mb_substr($_GET[$name], 0, 255) : '';

        return mb_check_encoding($valor, 'UTF-8') ? $valor : null;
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
        return ErrorPage::pagina(405, Textos::t('error.405'));
    }
}

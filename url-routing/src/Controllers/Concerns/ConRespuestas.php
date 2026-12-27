<?php

declare(strict_types=1);

namespace App\Controllers\Concerns;

use App\Support\Web\ErrorPage;
use App\Support\Nucleo\Textos;

/** The answers a controller gives: the standard read action, the error pages and the redirect. */
trait ConRespuestas
{
    /**
     * What mostrarSiExiste() takes as $movida for an entity that can be merged into another: an id that was
     * merged away ($aliasDe gives the id it became, null if it is not an alias) leads to the same page of
     * the one that stays. $accion is that page's action code, null for the entity's own page.
     *
     * @param callable(int): ?int $aliasDe
     * @return callable(int): ?string
     */
    protected static function movida(string $entidad, callable $aliasDe, ?int $accion): callable
    {
        return static function (int $id) use ($entidad, $aliasDe, $accion): ?string {
            $destino = $aliasDe($id);
            if ($destino === null) {
                return null;
            }

            return $accion === null ? enlace($entidad, $destino) : accion($entidad, $destino, $accion);
        };
    }

    /**
     * The standard read action: validate the route id (400), load the
     * resource with $find (404 when missing) and render $view with it under
     * $key, plus whatever $extra returns for that id. When the id is missing
     * but $movida gives the URL it moved to, that's a 301 there instead.
     *
     * @param callable(int): (array<string, mixed>|null) $find
     * @param (callable(int, array<string, mixed>): array<string, mixed>)|null $extra
     * @param (callable(int): ?string)|null $movida
     * @param array<string, mixed> $params
     */
    protected function mostrarSiExiste(
        array $params,
        callable $find,
        string $view,
        string $key,
        ?callable $extra = null,
        ?callable $movida = null
    ): string {
        $id = $this->validarId($params['id'] ?? null);
        if ($id === null) {
            return $this->peticionIncorrecta('Identificador inválido');
        }

        $row = $find((int)$id);
        if ($row === null) {
            $destino = $movida ? $movida((int)$id) : null;
            return $destino === null ? $this->noEncontrado() : $this->redirigir($destino, 301);
        }

        return view($view, [$key => $row] + ($extra ? $extra((int)$id, $row) : []));
    }

    protected function noEncontrado(?string $message = null): string
    {
        return ErrorPage::pagina(404, $message ?? Textos::t('error.404'));
    }

    protected function peticionIncorrecta(?string $message = null): string
    {
        return ErrorPage::pagina(400, $message ?? Textos::t('error.400'));
    }

    protected function prohibido(?string $message = null): string
    {
        return ErrorPage::pagina(403, $message ?? Textos::t('error.403'));
    }

    /** redirigir(), with a one-shot message on the page the visitor lands on (see ConPeticion::flash()). */
    protected function redirigirConAviso(string $mensaje, string $location): string
    {
        $this->flash($mensaje);

        return $this->redirigir($location);
    }

    /** 303 (the default) so a browser re-fetches the target with GET instead of replaying the POST; 301 for a URL that moved for good. */
    protected function redirigir(string $location, int $status = 303): string
    {
        header("Location: {$location}", true, $status);
        http_response_code($status);
        return '';
    }
}

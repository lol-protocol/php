<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Persona;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Nucleo\ServiceLocator;

/**
 * What every tab of a persona page does the same: read what it lists, show nothing when she is hidden, and follow a merge.
 *
 * Part of App\Controllers\Genealogy\Persona\Pestanas (and so of PersonaController): it only holds the methods.
 */
trait ConPestana
{
    /**
     * What a persona page lists about the persona: $lista($id) normally,
     * $vacio when the persona is hidden.
     *
     * @param callable(int): array<string, list<array<string, mixed>>> $lista
     * @param array<string, list<array<string, mixed>>> $vacio
     * @return callable(int, array<string, mixed>): array<string, list<array<string, mixed>>>
     */
    private static function salvoOculta(callable $lista, array $vacio): callable
    {
        return static fn(int $id, array $persona): array => $persona['oculta'] ? $vacio : $lista($id);
    }

    /**
     * The code of one of the persona's own actions in config/routes (/{id}/{code}/), asked of the router
     * that dispatched the request: the number is the config's to say, not this class's to repeat.
     */
    private static function codigoDe(string $accion): int
    {
        $codigo = ServiceLocator::getInstance()->enrutador()->codigoDeAccion('persona', $accion);
        if ($codigo === null) {
            throw new \LogicException("La acción «{$accion}» de persona no está en config/routes.");
        }

        return $codigo;
    }

    /**
     * One of the persona's pages: the standard read action (see mostrarSiExiste()) with what $datos lists about
     * her ($vacio, with the same keys, when she is hidden). $accion is the name of the page's action in
     * config/routes, null for the persona's own page: a merged-away id leads to the same page of the persona
     * it was merged into.
     *
     * @param array<string, mixed> $params
     * @param callable(PersonaRepository, int): array<string, list<array<string, mixed>>> $datos
     * @param array<string, list<array<string, mixed>>> $vacio
     */
    private function pestana(array $params, ?string $accion, string $vista, callable $datos, array $vacio): string
    {
        $repo = $this->repo();

        return $this->mostrarSiExiste(
            $params,
            $repo->find(...),
            "genealogy/persona/{$vista}",
            'persona',
            self::salvoOculta(static fn(int $id): array => $datos($repo, $id), $vacio),
            self::movida('persona', $repo->aliasDe(...), $accion === null ? null : self::codigoDe($accion))
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Coleccion;

use App\Repositories\Genealogy\PersonaRepository;

/**
 * Who is in a tree: the personas that can be added to it and the form that adds or removes the ticked ones.
 *
 * Part of App\Controllers\Genealogy\ColeccionController (its constants and state): it only holds the methods.
 */
trait Composicion
{
    /**
     * What the "add" form of the edit page shows: the personas of `?persona=` that are not in this tree, or, with nothing
     * typed, the ones in no tree at all (nobody sees them until they are in a public one).
     *
     * @return array{buscada: string, candidatas: list<array<string, mixed>>, hayMas: bool}
     */
    private function candidatas(int $id): array
    {
        $buscada = trim($this->textoGet('persona') ?? '');
        $filas = (new PersonaRepository($this->db(), $this->privacidad()))->paraAgregar($id, $buscada, self::CANDIDATAS + 1);

        return ['buscada' => $buscada, 'candidatas' => array_slice($filas, 0, self::CANDIDATAS), 'hayMas' => count($filas) > self::CANDIDATAS];
    }

    /** The form posts `cambio` = "agregar" or "quitar" and the ticked `personas[]`. */
    private function guardarPersonas(int $id): string
    {
        $cambio = $this->textoPost('cambio');
        if (!in_array($cambio, ['agregar', 'quitar'], true)) {
            return $this->peticionIncorrecta('Valor inválido');
        }

        $marcadas = $this->postIds('personas');
        $cuantas = $cambio === 'agregar' ? $this->repo()->agregar($id, $marcadas) : $this->repo()->quitar($id, $marcadas);
        // The tree's id and how many: never who.
        log_info('coleccion_personas changed', ['coleccion_id' => $id, 'cambio' => $cambio, 'personas' => $cuantas]);

        return $this->redirigirConAviso(match (true) {
            $marcadas === [] => 'No marcaste a nadie.',
            $cambio === 'agregar' => "Personas agregadas: {$cuantas}.",
            default => "Personas quitadas: {$cuantas}.",
        }, accion('coleccion', $id, 2));
    }
}

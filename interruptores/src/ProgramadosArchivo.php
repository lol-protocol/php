<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Leer y cambiar var/programados.json, siempre bajo bloqueo. */
trait ProgramadosArchivo
{
    /** @return list<array<string, mixed>> */
    private function leer(): array
    {
        return array_values(Archivos::leerJson($this->ruta, 'cambios programados'));
    }

    /** @param callable(list<array<string, mixed>>): list<array<string, mixed>> $cambio */
    private function modificar(callable $cambio): void
    {
        Archivos::conBloqueo($this->ruta, 'los cambios programados', function () use ($cambio): void {
            Archivos::escribirAtomico($this->ruta, Archivos::aJson($cambio($this->leer())));
        });
    }
}

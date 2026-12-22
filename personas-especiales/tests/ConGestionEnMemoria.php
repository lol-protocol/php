<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\AuditoriaEnMemoria;
use PersonasEspeciales\Gestion;
use PersonasEspeciales\RegistroEnMemoria;

/** Una gestión sobre registro y auditoría en memoria, para las pruebas que no necesitan base. */
trait ConGestionEnMemoria
{
    use ConSolicitudes;

    /** @return array{Gestion, RegistroEnMemoria, AuditoriaEnMemoria} */
    private function enMemoria(): array
    {
        $registro = new RegistroEnMemoria();
        $auditoria = new AuditoriaEnMemoria();

        return [new Gestion($registro, $auditoria), $registro, $auditoria];
    }
}

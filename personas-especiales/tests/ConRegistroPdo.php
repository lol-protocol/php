<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\RegistroPdo;

/** Lo común de las pruebas del registro en PostgreSQL: la base limpia, las solicitudes de prueba y el registro. */
trait ConRegistroPdo
{
    use ConBaseLimpia;
    use ConSolicitudes;

    private RegistroPdo $registro;

    protected function setUp(): void
    {
        $this->registro = new RegistroPdo($this->pdo);
    }
}

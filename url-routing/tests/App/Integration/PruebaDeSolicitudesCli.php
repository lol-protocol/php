<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\SolicitudRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoConBase;

/** Lo común de las pruebas de bin/solicitudes.php: una base SQLite migrada, el comando como subproceso y el repositorio. */
abstract class PruebaDeSolicitudesCli extends TestCase
{
    use ComandoConBase;

    protected SolicitudRepository $repo;

    protected function setUp(): void
    {
        $this->crearBase('solicitudes_cli_');
        $this->repo = new SolicitudRepository($this->db);
    }

    /** @return array{0: int, 1: string, 2: string} */
    protected function correr(string ...$args): array
    {
        return $this->ejecutarConBase('solicitudes', $args);
    }
}

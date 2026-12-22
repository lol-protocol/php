<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoDePrueba;

/** Lo común de las pruebas de bin/solicitudes.php: una base SQLite migrada, el comando como subproceso y el repositorio. */
abstract class PruebaDeSolicitudesCli extends TestCase
{
    use ComandoDePrueba;

    protected string $archivo;
    protected Database $db;
    protected SolicitudRepository $repo;

    protected function setUp(): void
    {
        $this->archivo = tempnam(sys_get_temp_dir(), 'solicitudes_cli_') . '.sqlite';
        $this->db = new Database('sqlite:' . $this->archivo);
        (new Migrator($this->db, dirname(__DIR__, 3) . '/database/genealogy', 'genealogy'))->migrate();
        $this->repo = new SolicitudRepository($this->db);
    }

    protected function tearDown(): void
    {
        foreach ([$this->archivo, $this->archivo . '-wal', $this->archivo . '-shm'] as $f) {
            @unlink($f);
        }
        @unlink(substr($this->archivo, 0, -7));
    }

    /** @return array{0: int, 1: string, 2: string} */
    protected function correr(string ...$args): array
    {
        return $this->ejecutarComando('solicitudes', $args, ['DB_DSN_GENEALOGY' => 'sqlite:' . $this->archivo]);
    }
}

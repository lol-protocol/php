<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoDePrueba;
use Tests\Support\ConCarpetaDeCopias;

/** Lo común de las pruebas de bin/copias.php: una carpeta de trabajo, el comando como subproceso, las copias que quedan y una clave pública de age. */
abstract class PruebaDeCopiasCli extends TestCase
{
    use ComandoDePrueba;
    use ConCarpetaDeCopias;

    protected function setUp(): void
    {
        $this->crearCarpeta('copias_cli_');
        foreach (['g', 'p'] as $sitio) {
            $db = new Database('sqlite:' . $this->dir . "/origen/{$sitio}.sqlite");
            $db->ejecutar('CREATE TABLE t (id INTEGER PRIMARY KEY)');
        }
    }

    /** @return array{0: int, 1: string, 2: string} */
    protected function correr(string ...$args): array
    {
        return $this->ejecutarComando('copias', $args, [
            'DB_DSN_GENEALOGY' => 'sqlite:' . $this->dir . '/origen/g.sqlite',
            'DB_DSN_POS' => 'sqlite:' . $this->dir . '/origen/p.sqlite',
        ]);
    }

    /** @return list<string> */
    protected function copias(): array
    {
        return array_map('basename', glob($this->dir . '/copias/*') ?: []);
    }
}

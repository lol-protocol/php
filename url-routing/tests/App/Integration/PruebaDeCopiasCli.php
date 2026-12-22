<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoDePrueba;

/** Lo común de las pruebas de bin/copias.php: una carpeta de trabajo, el comando como subproceso, las copias que quedan y una clave pública de age. */
abstract class PruebaDeCopiasCli extends TestCase
{
    use ComandoDePrueba;

    protected string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/copias_cli_' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/origen', 0777, true);
        foreach (['g', 'p'] as $sitio) {
            $db = new Database('sqlite:' . $this->dir . "/origen/{$sitio}.sqlite");
            $db->execute('CREATE TABLE t (id INTEGER PRIMARY KEY)');
        }
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{*,*/*}', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        foreach (['/copias', '/origen', ''] as $sub) {
            @rmdir($this->dir . $sub);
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

    /** @return string a public age key, or skips the test without age */
    protected function clavePublicaAge(): string
    {
        if (trim((string)shell_exec('command -v age age-keygen 2>/dev/null')) === '') {
            $this->markTestSkipped('needs age and age-keygen on the PATH');
        }
        $archivo = $this->dir . '/origen/k.txt';
        shell_exec('age-keygen -o ' . escapeshellarg($archivo) . ' 2>/dev/null');
        preg_match('/age1[a-z0-9]{58}/', (string)file_get_contents($archivo), $m);

        return $m[0];
    }
}

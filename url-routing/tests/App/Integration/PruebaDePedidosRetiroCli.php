<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoDePrueba;

/** Lo común de las pruebas de bin/pedidos-retiro.php: una base SQLite migrada, el comando como subproceso y un pedido con su antigüedad. */
abstract class PruebaDePedidosRetiroCli extends TestCase
{
    use ComandoDePrueba;

    protected string $archivo;
    protected Database $db;
    protected RetiroRepository $repo;

    protected function setUp(): void
    {
        $this->archivo = tempnam(sys_get_temp_dir(), 'pedidos_cli_') . '.sqlite';
        $this->db = new Database('sqlite:' . $this->archivo);
        (new Migrator($this->db, dirname(__DIR__, 3) . '/database/genealogy', 'genealogy'))->migrate();
        $this->repo = new RetiroRepository($this->db);
    }

    protected function tearDown(): void
    {
        foreach ([$this->archivo, $this->archivo . '-wal', $this->archivo . '-shm'] as $f) {
            @unlink($f);
        }
        @unlink(substr($this->archivo, 0, -7));
    }

    /** @param list<string> $php options for the php binary itself (-d ...) @return array{0: int, 1: string, 2: string} exit code, stdout, stderr */
    protected function correr(array $args = [], array $env = [], array $php = []): array
    {
        return $this->ejecutarComando('pedidos-retiro', $args, $env + ['DB_DSN_GENEALOGY' => 'sqlite:' . $this->archivo], $php);
    }

    protected function pedido(int $horas, string $detalle = 'Es falso.', string $contacto = 'quien@example.com'): int
    {
        $numero = $this->repo->crear('persona', 6128473105, 'me_nombra', $detalle, $contacto);
        $this->db->execute('UPDATE pedidos_retiro SET creado_en = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - $horas * 3600), $numero]);

        return $numero;
    }

    /** A resolved pedido whose last event happened $meses months ago. */
    protected function resuelto(string $decision, int $meses): int
    {
        $numero = $this->pedido(1, 'Mi dirección es Calle Falsa 123.', 'secreto@example.com');
        $this->repo->decidir($numero, $decision, 'Listo.');
        $fecha = date('Y-m-d H:i:s', strtotime("-{$meses} months"));
        $this->db->execute('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ?', [$fecha, $numero]);

        return $numero;
    }
}

<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\RetiroRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoConBase;

/** Lo común de las pruebas de bin/pedidos-retiro.php: una base SQLite migrada, el comando como subproceso y un pedido con su antigüedad. */
abstract class PruebaDePedidosRetiroCli extends TestCase
{
    use ComandoConBase;

    protected RetiroRepository $repo;

    protected function setUp(): void
    {
        $this->crearBase('pedidos_cli_');
        $this->repo = new RetiroRepository($this->db);
    }

    /** @param list<string> $php options for the php binary itself (-d ...) @return array{0: int, 1: string, 2: string} exit code, stdout, stderr */
    protected function correr(array $args = [], array $env = [], array $php = []): array
    {
        return $this->ejecutarConBase('pedidos-retiro', $args, $env, $php);
    }

    protected function pedido(int $horas, string $detalle = 'Es falso.', string $contacto = 'quien@example.com'): int
    {
        $numero = $this->repo->crear('persona', 6128473105, 'me_nombra', $detalle, $contacto);
        $this->db->ejecutar('UPDATE pedidos_retiro SET creado_en = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - $horas * 3600), $numero]);

        return $numero;
    }

    /** A resolved pedido whose last event happened $meses months ago. */
    protected function resuelto(string $decision, int $meses): int
    {
        $numero = $this->pedido(1, 'Mi dirección es Calle Falsa 123.', 'secreto@example.com');
        $this->repo->decidir($numero, $decision, 'Listo.');
        $fecha = date('Y-m-d H:i:s', strtotime("-{$meses} months"));
        $this->db->ejecutar('UPDATE pedido_retiro_eventos SET ocurrido_en = ? WHERE pedido_id = ?', [$fecha, $numero]);

        return $numero;
    }
}

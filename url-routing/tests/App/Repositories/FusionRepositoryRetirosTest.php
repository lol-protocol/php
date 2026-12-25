<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\FusionRepository;
use App\Repositories\Genealogy\RetiroRepository;
use App\Repositories\Genealogy\SolicitudRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeFusionRepository;

/**
 * A pedido de retiro that a merge would undo or lose blocks it; the rest of a persona's history goes with the one that stays.
 */
class FusionRepositoryRetirosTest extends PruebaDeFusionRepository
{
    /** @return iterable<string, array{string, int, ?string}> motor, sobre quién es el pedido y qué se decidió (null: nada) */
    public static function pedidosQueBloquean(): iterable
    {
        foreach (self::drivers() as $driver => [$d]) {
            foreach (['ocultar', 'retirar'] as $decision) {
                yield "{$driver}: duplicado, {$decision}" => [$d, self::DUPLICADO, $decision];
                yield "{$driver}: la que queda, {$decision}" => [$d, self::JUAN, $decision];
            }
            yield "{$driver}: duplicado, sin decidir" => [$d, self::DUPLICADO, null];
        }
    }

    #[DataProvider('pedidosQueBloquean')]
    public function testRefusesAMergeThatWouldUndoOrLoseAPedido(string $driver, int $sobre, ?string $decision): void
    {
        $db = $this->conDuplicado($driver);
        $pedidos = new RetiroRepository($db);
        $numero = $pedidos->crear('persona', $sobre, 'me_nombra', 'x', 'a@example.com');
        if ($decision !== null) {
            $pedidos->decidir($numero, $decision, null);
        }

        try {
            (new FusionRepository($db))->fusionar(self::DUPLICADO, self::JUAN);
            $this->fail('the merge should have been refused');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('pedido de retiro', $e->getMessage());
        }
        $this->assertSame(1, (int)$db->fetchValue('SELECT COUNT(*) FROM personas WHERE id = ?', [self::DUPLICADO]), 'nobody was deleted');
    }

    #[DataProvider('drivers')]
    public function testTheHistoryGoesWithThePersonaThatStays(string $driver): void
    {
        $db = $this->conDuplicado($driver);
        $pedidos = new RetiroRepository($db);
        $pedidos->decidir($pedidos->crear('persona', self::DUPLICADO, 'otro', 'x', 'a@example.com'), 'rechazar', null);
        $pedidos->crear('persona', self::JUAN, 'otro', 'sin decidir, sobre la que queda', 'b@example.com');
        (new SolicitudRepository($db))->crear(self::DUPLICADO, 'acceso', 'x', 'c@example.com');
        $db->execute("INSERT INTO rectificaciones_persona (id, persona_id, corregida_en, que) VALUES (1, ?, '2026-01-10 10:00:00', 'personas.nombres')", [self::DUPLICADO]);

        $fusion = new FusionRepository($db);
        $resumen = $fusion->resumen(self::DUPLICADO);
        $this->assertSame([1, 1, 1], [$resumen['solicitudes_persona'], $resumen['rectificaciones_persona'], $resumen['pedidos_retiro']]);
        $fusion->fusionar(self::DUPLICADO, self::JUAN);

        foreach (['solicitudes_persona' => 'persona_id', 'rectificaciones_persona' => 'persona_id', 'pedidos_retiro' => 'recurso_id'] as $tabla => $columna) {
            $this->assertSame(0, (int)$db->fetchValue("SELECT COUNT(*) FROM {$tabla} WHERE {$columna} = ?", [self::DUPLICADO]), $tabla);
            $this->assertNotSame(0, (int)$db->fetchValue("SELECT COUNT(*) FROM {$tabla} WHERE {$columna} = ?", [self::JUAN]), $tabla);
        }
    }
}

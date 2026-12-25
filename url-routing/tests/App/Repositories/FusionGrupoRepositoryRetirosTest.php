<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\FusionGrupoRepository;
use App\Repositories\Genealogy\RetiroRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeFusionGrupoRepository;

/** A pedido de retiro that a merge of grupos would undo or lose blocks it. */
class FusionGrupoRepositoryRetirosTest extends PruebaDeFusionGrupoRepository
{
    /** A page the owner hid keeps answering 410 on its old id: merging it away would bury that decision. */
    #[DataProvider('drivers')]
    public function testAGroupWithAWithdrawalPedidoIsNotMerged(string $driver): void
    {
        $db = $this->conDuplicado($driver);
        $pedidos = new RetiroRepository($db);
        $pedidos->decidir($pedidos->crear('grupo', self::DUPLICADO, 'otro', 'x', 'c@example.com'), 'ocultar', null);

        try {
            (new FusionGrupoRepository($db))->fusionar(self::DUPLICADO, self::GARCIA);
            $this->fail('A hidden grupo was merged away');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('pedido de retiro', $e->getMessage());
            $this->assertSame(1, (int)$db->fetchValue('SELECT COUNT(*) FROM grupos WHERE id = ?', [self::DUPLICADO]));
        }
    }

    /** A pedido still waiting on the grupo that disappears would point at nothing. */
    #[DataProvider('drivers')]
    public function testAGroupWithAPedidoStillWaitingIsNotMergedAway(string $driver): void
    {
        $db = $this->conDuplicado($driver);
        (new RetiroRepository($db))->crear('grupo', self::DUPLICADO, 'otro', 'x', 'c@example.com');

        $this->expectExceptionMessage('pedido de retiro');
        (new FusionGrupoRepository($db))->fusionar(self::DUPLICADO, self::GARCIA);
    }
}

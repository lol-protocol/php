<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\FusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeFusionRepository;

/**
 * A pending or active exclusion blocks the merge, and a merge keeps the ones that no longer apply.
 */
class FusionRepositoryExclusionesTest extends PruebaDeFusionRepository
{
    /** @return iterable<string, array{string, string, string}> quién tiene la exclusión (duplicado o vigente) y en qué estado */
    public static function exclusionesQueBloquean(): iterable
    {
        foreach (['sqlite', ...(getenv('TEST_PG_DSN') ? ['pgsql'] : [])] as $driver) {
            foreach (['duplicado', 'vigente'] as $quien) {
                foreach (['pendiente', 'activa'] as $estado) {
                    yield "{$driver}: {$quien} {$estado}" => [$driver, $quien, $estado];
                }
            }
        }
    }

    #[DataProvider('exclusionesQueBloquean')]
    public function testRefusesToMergeAPersonaWithAPendingOrActiveExclusionAndChangesNothing(string $driver, string $quien, string $estado): void
    {
        $db = $this->conDuplicado($driver);
        $this->excluir($db, $quien === 'duplicado' ? self::DUPLICADO : self::JUAN, $estado);

        try {
            (new FusionRepository($db))->fusionar(self::DUPLICADO, self::JUAN);
            $this->fail('the merge should have been refused');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('exclusión', $e->getMessage());
        }
        $this->assertSame(1, (int)$db->fetchValue('SELECT COUNT(*) FROM personas WHERE id = ?', [self::DUPLICADO]), 'nobody was deleted');
        $this->assertSame(1, (int)$db->fetchValue('SELECT COUNT(*) FROM exclusion'), 'and the exclusion is where it was');
        $this->assertSame(0, (int)$db->fetchValue('SELECT COUNT(*) FROM persona_alias WHERE id = ?', [self::DUPLICADO]));
    }

    #[DataProvider('drivers')]
    public function testAMergeKeepsTheExclusionsThatNoLongerApplyWithThePersonaThatStays(string $driver): void
    {
        $db = $this->conDuplicado($driver);
        $this->excluir($db, self::DUPLICADO, 'rechazada');
        $this->excluir($db, self::DUPLICADO, 'revocada');

        (new FusionRepository($db))->fusionar(self::DUPLICADO, self::JUAN);

        $this->assertSame(
            [self::JUAN, self::JUAN],
            array_map('intval', array_column($db->fetchAll('SELECT persona_id FROM exclusion ORDER BY id'), 'persona_id')),
            'they do not point at an id that no longer exists'
        );
        $this->assertSame(0, (int)$db->fetchValue("SELECT COUNT(*) FROM exclusion WHERE estado IN ('pendiente', 'activa')"));
    }
}

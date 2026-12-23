<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\FusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeFusionRepository;
use Tests\Support\TestDatabases;

/**
 * What cannot be merged is refused and nothing changes.
 */
class FusionRepositoryRechazosTest extends PruebaDeFusionRepository
{
    /** @return array<string, array{string, int, int}> */
    public static function imposibles(): array
    {
        $casos = [];
        foreach (TestDatabases::drivers() as $driver => [$d]) {
            $casos += [
                "{$driver}: consigo misma" => [$d, self::JUAN, self::JUAN],
                "{$driver}: no existe" => [$d, 6128473189, self::JUAN],
                "{$driver}: hijo y padre" => [$d, self::CARLOS, self::JUAN],
                "{$driver}: conyuges" => [$d, self::ELENA, self::JUAN],
            ];
        }

        return $casos;
    }

    #[DataProvider('imposibles')]
    public function testRefusesWhatCantBeTheSamePersonAndChangesNothing(string $driver, int $duplicado, int $vigente): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $antes = (int)$db->fetchValue('SELECT COUNT(*) FROM personas');

        try {
            (new FusionRepository($db))->fusionar($duplicado, $vigente);
            $this->fail('the merge should have been refused');
        } catch (\DomainException) {
            $this->assertSame($antes, (int)$db->fetchValue('SELECT COUNT(*) FROM personas'));
        }
    }
}

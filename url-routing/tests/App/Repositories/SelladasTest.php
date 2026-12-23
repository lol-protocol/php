<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Base\AvisoUnico;
use App\Repositories\Repository;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** AvisoUnico::selladas(): what keeps two overlapping runs of a cron job from announcing or erasing the same row twice. */
final class SelladasTest extends TestCase
{
    #[DataProviderExternal(TestDatabases::class, 'drivers')]
    public function testARowAnotherRunStampedAfterItWasReadIsNotCountedAgain(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute('CREATE TABLE sellos (id INTEGER PRIMARY KEY, sello VARCHAR(19))');
        $db->execute("INSERT INTO sellos (id, sello) VALUES (1, NULL), (2, '2026-01-01 00:00:00'), (3, NULL)");
        $repo = new class ($db) extends Repository {
            use AvisoUnico;

            /** @param list<array<string, mixed>> $filas */
            public function sellar(array $filas, int $ahora): array
            {
                return $this->selladas($filas, 'UPDATE sellos SET sello = ? WHERE id = ? AND sello IS NULL', $ahora);
            }
        };
        // The three were read with the stamp empty; the other run stamped number 2 before this one got to it.
        $leidas = [['id' => 1, 'x' => 'a'], ['id' => 2, 'x' => 'b'], ['id' => 3, 'x' => 'c']];

        $this->assertSame([$leidas[0], $leidas[2]], $repo->sellar($leidas, strtotime('2026-05-02 08:00:00')));
        $this->assertSame('2026-01-01 00:00:00', $db->fetchValue('SELECT sello FROM sellos WHERE id = 2'), 'the first stamp stays');
        $this->assertSame('2026-05-02 08:00:00', $db->fetchValue('SELECT sello FROM sellos WHERE id = 3'));
        $this->assertSame([], $repo->sellar($leidas, time()), 'once');
    }
}

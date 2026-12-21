<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** What the public form asks the repository: how many requests wait, and whether a persona already has one open. */
class ExclusionAbiertaTest extends TestCase
{
    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    #[DataProvider('drivers')]
    public function testOnlyThePendingCountTowardsTheQueue(string $driver): void
    {
        $repo = new ExclusionRepository(TestDatabases::fresh($driver, 'genealogy'));
        $this->assertSame(0, $repo->pendientesEnTotal());

        foreach (['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4] as $id => $persona) {
            $repo->solicitar($id, 1_000_000_000 + $persona, 'persona', 'otro', 'x');
        }
        $repo->verificar('b', 'visto', 'revisor');
        $repo->rechazar('c', 'duplicada', 'revisor');
        $repo->verificar('d', 'visto', 'revisor');
        $repo->revocar('d', 'revisor');

        $this->assertSame(1, $repo->pendientesEnTotal(), 'a: the others are in force, rejected or revoked');
    }

    #[DataProvider('drivers')]
    public function testARequestIsOpenWhileItWaitsOrIsInForceNotAfter(string $driver): void
    {
        $repo = new ExclusionRepository(TestDatabases::fresh($driver, 'genealogy'));
        $persona = 1_000_000_001;
        $this->assertFalse($repo->abiertaPara($persona));

        $repo->solicitar('a', $persona, 'persona', 'otro', 'x');
        $this->assertTrue($repo->abiertaPara($persona), 'waiting');
        $this->assertFalse($repo->abiertaPara($persona + 1), 'another persona');

        $repo->verificar('a', 'visto', 'revisor');
        $this->assertTrue($repo->abiertaPara($persona), 'in force');

        $repo->revocar('a', 'revisor');
        $this->assertFalse($repo->abiertaPara($persona), 'revoked');

        $repo->solicitar('b', $persona, 'persona', 'otro', 'x');
        $repo->rechazar('b', 'otra', 'revisor');
        $this->assertFalse($repo->abiertaPara($persona), 'rejected');
    }

    #[DataProvider('drivers')]
    public function testItKnowsWhetherThePersonaExists(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [1_000_000_001, 'Rosa', 'Excluible']);
        $repo = new ExclusionRepository($db);

        $this->assertTrue($repo->personaExiste(1_000_000_001));
        $this->assertFalse($repo->personaExiste(1_000_000_002));
    }

    #[DataProvider('drivers')]
    public function testTheBaseItselfAllowsOnlyOneOpenRequestPerPersona(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $repo = new ExclusionRepository($db);
        $persona = 1_000_000_001;

        $this->assertTrue($repo->solicitarSiLibre('a', $persona, 'persona', 'otro', 'x'));
        $this->assertFalse($repo->solicitarSiLibre('b', $persona, 'persona', 'otro', 'x'), 'waiting');
        $this->assertNull($repo->find('b'), 'nothing of it was written, nor its event');
        $this->assertSame(['solicitada'], array_column($repo->eventos('a'), 'tipo'));

        $repo->verificar('a', 'visto', 'revisor');
        $this->assertFalse($repo->solicitarSiLibre('c', $persona, 'persona', 'otro', 'x'), 'in force');

        $repo->revocar('a', 'revisor');
        $this->assertTrue($repo->solicitarSiLibre('d', $persona, 'persona', 'otro', 'x'), 'revoked: it may be asked again');
        $repo->rechazar('d', 'otra', 'revisor');
        $this->assertTrue($repo->solicitarSiLibre('e', $persona, 'persona', 'otro', 'x'), 'rejected: it may be asked again');
        $this->assertTrue($repo->solicitarSiLibre('f', $persona + 1, 'persona', 'otro', 'x'), 'another persona');
    }

    #[DataProvider('drivers')]
    public function testAnErrorThatIsNotTheIndexIsNotHidden(string $driver): void
    {
        $repo = new ExclusionRepository(TestDatabases::fresh($driver, 'genealogy'));
        $repo->solicitar('a', 1_000_000_001, 'persona', 'otro', 'x');

        $this->expectException(\PDOException::class);
        $repo->solicitarSiLibre('a', 1_000_000_002, 'persona', 'otro', 'x'); // the same id: the primary key, and she has none open
    }
}

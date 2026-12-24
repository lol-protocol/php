<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionPanel;
use App\Repositories\Genealogy\ExclusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * What the review queue lists: the pending requests and the ones in force, each with its history; nothing in a state
 * that hides nobody (rejected, revoked), and never the proof, the reason nor anything about the person but her id.
 */
class ExclusionPanelTest extends TestCase
{
    private const T0 = 1_768_000_000;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    #[DataProvider('drivers')]
    public function testListsThePendingAndTheOnesInForceAndNothingElse(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $repo = new ExclusionRepository($db);
        foreach (['p-1' => 1_000_000_001, 'p-2' => 1_000_000_002, 'a-1' => 1_000_000_003, 'a-2' => 1_000_000_004, 'r-1' => 1_000_000_005, 'v-1' => 1_000_000_006] as $id => $persona) {
            $repo->solicitar($id, $persona, 'persona', 'otro', 'quien-pide', self::T0);
        }
        $repo->verificar('a-1', 'Cédula 1234.', 'revisor', self::T0 + 10);
        $repo->verificar('a-2', 'Cédula 5678.', 'revisor', self::T0 + 20);
        $repo->rechazar('r-1', 'no_corresponde', 'revisor', self::T0 + 30);
        $repo->verificar('v-1', 'Cédula 9999.', 'revisor', self::T0 + 40);
        $repo->revocar('v-1', 'propietario', self::T0 + 50);

        $cola = (new ExclusionPanel($db))->cola();

        $this->assertSame(['p-1', 'p-2'], array_column($cola['pendientes'], 'id'), 'only the pending, oldest first');
        $this->assertSame(['a-2', 'a-1'], array_column($cola['activas'], 'id'), 'only the ones in force, the latest first');
        $this->assertSame(
            [['solicitada', 'quien-pide'], ['verificada', 'revisor']],
            array_map(static fn(array $e): array => [$e['tipo'], $e['actor']], $cola['activas'][1]['eventos'])
        );
        $this->assertSame(['solicitada'], array_column($cola['pendientes'][0]['eventos'], 'tipo'));
    }

    #[DataProvider('drivers')]
    public function testItNeverCarriesTheProofTheReasonNorWhatTheyWrote(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $repo = new ExclusionRepository($db);
        $repo->solicitar('a-1', 1_000_000_001, 'apoderado', 'seguridad', 'quien-pide', self::T0);
        $repo->verificar('a-1', 'Cédula 1234 de la señora Pérez', 'revisor', self::T0 + 10);
        $repo->solicitar('p-1', 1_000_000_002, 'persona', 'otro', 'quien-pide', self::T0);

        $cola = (new ExclusionPanel($db))->cola();

        $this->assertStringNotContainsString('1234', json_encode($cola, JSON_THROW_ON_ERROR));
        foreach ([...$cola['pendientes'], ...$cola['activas']] as $fila) {
            $this->assertArrayNotHasKey('prueba', $fila);
            $this->assertArrayNotHasKey('razon', $fila);
            $this->assertSame(['id', 'persona_id', 'solicitante', 'motivo', 'creada_en', 'eventos', 'contacto', 'bloqueo'], array_keys($fila));
        }
    }

    #[DataProvider('drivers')]
    public function testAnEmptyQueueIsTwoEmptyLists(string $driver): void
    {
        $this->assertSame(['pendientes' => [], 'activas' => []], (new ExclusionPanel(TestDatabases::fresh($driver, 'genealogy')))->cola());
    }

    #[DataProvider('drivers')]
    public function testItListsAtMostTheLatestOnesInForce(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $repo = new ExclusionRepository($db);
        $total = ExclusionPanel::ACTIVAS_VISIBLES + 3;
        for ($i = 1; $i <= $total; $i++) {
            $repo->solicitar("e-{$i}", 1_000_000_000 + $i, 'persona', 'otro', 'quien-pide', self::T0);
            $repo->verificar("e-{$i}", 'Cédula.', 'revisor', self::T0 + $i);
        }

        $activas = (new ExclusionPanel($db))->cola()['activas'];

        $this->assertCount(ExclusionPanel::ACTIVAS_VISIBLES, $activas);
        $this->assertSame("e-{$total}", $activas[0]['id'], 'the latest first');
        $this->assertNotContains('e-1', array_column($activas, 'id'));
    }
}

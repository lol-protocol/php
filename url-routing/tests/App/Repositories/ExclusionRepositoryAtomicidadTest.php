<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionTransiciones;

/**
 * ExclusionRepository: if the event cannot be written the change of state is undone, and a repeated id writes nothing.
 */
class ExclusionRepositoryAtomicidadTest extends PruebaDeExclusionTransiciones
{
    #[DataProvider('drivers')]
    public function testSiElEventoNoSePuedeEscribirElCambioDeEstadoSeDeshace(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);
        $db->ejecutar('DROP TABLE exclusion_evento');

        try {
            $repo->verificar('s-1', 'Cédula.', 'revisor-1', self::T0 + 60);
            $this->fail('Debía fallar: no hay dónde escribir el evento.');
        } catch (\PDOException) {
            $this->assertSame('pendiente', $repo->find('s-1')['estado'], 'un estado sin su evento dejaría el registro sin explicación');
            $this->assertSame('Rosa', $this->nombreVisible($db));
        }
    }

    #[DataProvider('drivers')]
    public function testUnIdRepetidoNoEscribeNada(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));
        $this->pedir($repo);

        try {
            $this->pedir($repo);
            $this->fail('Debía fallar: el id ya existe.');
        } catch (\PDOException) {
            $this->assertCount(1, $repo->eventos('s-1'));
        }
    }
}

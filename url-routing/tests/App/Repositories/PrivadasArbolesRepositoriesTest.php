<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Dominio\GedcomExporter;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Lo privado en los árboles: el padrino sin nombre, el árbol público y el privado, y el GEDCOM. */
final class PrivadasArbolesRepositoriesTest extends PruebaDePrivadasRepositories
{

    /** A link from a public tree to him stays, unnamed, so the tree keeps its shape. */
    #[DataProvider('drivers')]
    public function testHeIsAnUnnamedGodfatherInAntoniosVinculos(string $driver): void
    {
        $filas = (new PersonaRepository($this->db($driver), self::visita()))->vinculos(self::ANTONIO);
        $padrino = array_values(array_filter($filas, static fn(array $f): bool => (int)$f['id'] === self::MANUEL));

        $this->assertCount(1, $padrino);
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $padrino[0]['nombres']);
        $this->assertNull($padrino[0]['nacimiento']);
        $this->assertTrue($padrino[0]['oculta']);
    }

    #[DataProvider('drivers')]
    public function testThePublicTreeHasNothingOfHimAndThePrivateOneIsForTheOwner(string $driver): void
    {
        $repo = new ColeccionRepository($this->db($driver), self::visita());

        $this->assertNotContains(self::MANUEL, self::ids($repo->personas(self::PUBLICA)));
        $this->assertNotContains(1048294, array_map('intval', array_column($repo->buscar(''), 'id')), 'private trees are not listed');
    }

    /** He is in no public tree, so no public GEDCOM can list him; if he were linked from one, the file must carry no data of his. */
    #[DataProvider('drivers')]
    public function testNoGedcomAVisitorCanGetCarriesHisData(string $driver): void
    {
        $repo = new ColeccionRepository($this->db($driver), self::visita());
        $gedcom = (new GedcomExporter())->export($repo->personasParaExportar(self::PUBLICA), 'Familia García');

        foreach (['Manuel', 'Ruiz Cano', '1870', '1944'] as $dato) {
            $this->assertStringNotContainsString($dato, $gedcom, $dato);
        }
    }
}

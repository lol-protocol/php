<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Repositorios de genealogía: leer una persona, buscar sin tildes ni mayúsculas, el sitemap y los ids fusionados. */
final class GenealogyRepositoriesTest extends PruebaDeGenealogyRepositories
{

    #[DataProvider('drivers')]
    public function testFindPersonaTakesDatesFromEvents(string $driver): void
    {
        $juan = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->find(self::JUAN);

        $this->assertSame('Juan', $juan['nombres']);
        $this->assertSame('1925-02-14', $juan['nacimiento']);
        $this->assertNull($juan['defuncion']);
        $this->assertSame('mx/jal/gdl', $juan['lugar_nacimiento']);
        $this->assertSame('García', $juan['grupo_apellido']);
    }

    #[DataProvider('drivers')]
    public function testFindMissingPersonaIsNull(string $driver): void
    {
        $this->assertNull((new PersonaRepository($this->db($driver), Privacidad::propietario()))->find(9999999999));
    }

    #[DataProvider('drivers')]
    public function testSearchIgnoresAccentsAndCase(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), Privacidad::publica());
        $nombres = static fn(array $filas): array => array_map(static fn(array $f): string => $f['nombres'] . ' ' . $f['apellidos'], $filas);

        foreach (['alvarez', 'ÁLVAREZ', 'álvarez', 'jose garcia'] as $texto) {
            $this->assertContains('José García Álvarez', $nombres($repo->buscar($texto)), $texto);
        }
        $this->assertContains('García', array_column((new GrupoRepository($this->db($driver)))->buscar('GARCIA'), 'apellido'));
    }

    #[DataProvider('drivers')]
    public function testSitemapListsOnlyWhatAVisitorMaySee(string $driver): void
    {
        $repo = new SitemapRepository($this->db($driver), Privacidad::publica());

        $personas = $repo->claves('10', 1);
        $this->assertContains('6128473101', $personas);
        $this->assertNotContains((string)self::JUAN, $personas, 'born 1925: presumed alive');
        $this->assertNotContains((string)self::CARLOS, $personas, 'alive');
        $this->assertNotContains('6128473110', $personas, 'only in a private colección');
        $this->assertSame(count($personas), $repo->cuantas('10'));

        $this->assertSame(['1048293'], $repo->claves('7', 1), 'public colecciones only');
        $this->assertContains('mx/jal/gdl', $repo->claves('l', 1));
        $this->assertSame([], $repo->claves('10', 2));
    }

    #[DataProvider('drivers')]
    public function testAliasDePointsAMergedIdAtThePersonaThatStayed(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), Privacidad::publica());

        $this->assertSame(self::JUAN, $repo->aliasDe(6128473188));
        $this->assertNull($repo->aliasDe(self::JUAN), 'a live persona is not an alias');
        $this->assertNull($repo->aliasDe(9999999999));
    }
}

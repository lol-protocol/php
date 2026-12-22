<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\OrganizacionRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Repositorios de genealogía: dispersión de lugares de nacimiento, organizaciones y lugares con todo lo que cuelga de ellos. */
final class LugaresRepositoriesTest extends PruebaDeGenealogyRepositories
{

    #[DataProvider('drivers')]
    public function testGrupoDispersionCountsBirthplaces(string $driver): void
    {
        $rows = (new GrupoRepository($this->db($driver), Privacidad::propietario()))->dispersion(582317);

        $this->assertSame(
            ['mx/jal/gdl' => 3, 'es/ast/ovi' => 2, 'mx/jal/tlq' => 1],
            array_map('intval', array_column($rows, 'total', 'lugar_ruta'))
        );
    }

    #[DataProvider('drivers')]
    public function testOrganizacionMembersAndRecords(string $driver): void
    {
        $repo = new OrganizacionRepository($this->db($driver), Privacidad::propietario());

        $this->assertEqualsCanonicalizing([self::JUAN, 6128473107, 6128473110], self::ids($repo->miembros(10232)));
        $this->assertSame([81372001], self::ids($repo->registros(10232)));
    }

    #[DataProvider('drivers')]
    public function testLugarIncludesEverythingBelowIt(string $driver): void
    {
        $repo = new LugarRepository($this->db($driver), Privacidad::propietario());

        $this->assertSame(['mx', 'mx/jal', 'mx/jal/gdl'], array_column($repo->jerarquia('mx/jal/gdl'), 'ruta'));
        $this->assertSame(['mx/jal/gdl', 'mx/jal/tlq'], array_column($repo->hijos('mx/jal'), 'ruta'));

        $enMexico = self::ids($repo->personas('mx'));
        $enGuadalajara = self::ids($repo->personas('mx/jal/gdl'));

        $this->assertCount(6, $enMexico);
        $this->assertCount(5, $enGuadalajara);
        $this->assertNotContains(self::ROSA, $enGuadalajara, 'Rosa was born in Tlaquepaque');
        $this->assertContains(self::ROSA, $enMexico);
    }

    #[DataProvider('drivers')]
    public function testLugarDoesNotMatchSiblingCodePrefix(string $driver): void
    {
        // "mx/jal" must not pick up a hypothetical "mx/jalx" — the LIKE pattern
        // requires the separator.
        $this->assertSame([], (new LugarRepository($this->db($driver), Privacidad::propietario()))->personas('mx/ja'));
    }
}

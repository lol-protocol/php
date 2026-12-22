<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;

/** Repositorios de genealogía: ascendencia, descendencia, vínculos, cronología y la búsqueda por nombre. */
final class ParentescoRepositoriesTest extends PruebaDeGenealogyRepositories
{

    #[DataProvider('drivers')]
    public function testAscendenciaWalksAllGenerations(string $driver): void
    {
        $rows = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->ascendencia(self::CARLOS);

        $porGeneracion = [];
        foreach ($rows as $r) {
            $porGeneracion[(int)$r['generacion']][] = (int)$r['id'];
        }
        ksort($porGeneracion);

        $this->assertSame([
            1 => [6128473105, 6128473107],
            2 => [6128473103, 6128473104],
            3 => [6128473101, 6128473102],
        ], array_map(static function (array $ids) { sort($ids); return $ids; }, $porGeneracion));
    }

    #[DataProvider('drivers')]
    public function testAscendenciaRespectsGenerationCap(string $driver): void
    {
        $rows = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->ascendencia(self::CARLOS, 1);

        $this->assertSame([1], array_values(array_unique(array_map(static fn($r) => (int)$r['generacion'], $rows))));
    }

    #[DataProvider('drivers')]
    public function testDescendenciaFromTheRoot(string $driver): void
    {
        $rows = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->descendencia(self::JOSE);
        $ids = self::ids($rows);
        sort($ids);

        $this->assertSame([self::ANTONIO, self::JUAN, self::ROSA, self::CARLOS, 6128473109], $ids);
    }

    #[DataProvider('drivers')]
    public function testVinculosCoversEveryRelationKind(string $driver): void
    {
        $rows = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->vinculos(self::JUAN);

        $relaciones = [];
        foreach ($rows as $r) {
            $relaciones[$r['relacion']][] = (int)$r['id'];
        }

        $this->assertSame([self::ANTONIO], $relaciones['padre']);
        $this->assertSame([6128473104], $relaciones['madre']);
        $this->assertSame([6128473107], $relaciones['conyuge']);
        $this->assertSame([self::ROSA], $relaciones['hermano']);
        $this->assertEqualsCanonicalizing([self::CARLOS, 6128473109], $relaciones['hijo']);
        $this->assertSame(['padre', 'madre', 'conyuge', 'hermano', 'hijo'], array_keys($relaciones));
    }

    #[DataProvider('drivers')]
    public function testVinculosFindsLinksInBothDirections(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), Privacidad::propietario());

        $deCarlos = array_column($repo->vinculos(self::CARLOS), 'relacion', 'id');
        $deRosa = array_column($repo->vinculos(self::ROSA), 'relacion', 'id');

        $this->assertSame('padrino', $deCarlos[self::ROSA]);
        $this->assertSame('padrino', $deRosa[self::CARLOS]);
    }

    #[DataProvider('drivers')]
    public function testCronologiaIsInDateOrder(string $driver): void
    {
        $rows = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->cronologia(self::ANTONIO);

        $this->assertSame(
            ['nacimiento', 'migracion', 'migracion', 'matrimonio', 'defuncion'],
            array_column($rows, 'tipo')
        );
        $this->assertSame('Oviedo', $rows[0]['lugar_nombre']);
    }

    #[DataProvider('drivers')]
    public function testBuscarPersonaIsCaseInsensitive(string $driver): void
    {
        $rows = (new PersonaRepository($this->db($driver), Privacidad::propietario()))->buscar('GARCÍA martínez');

        $this->assertSame([self::CARLOS, 6128473109], self::ids($rows));
    }

    #[DataProvider('drivers')]
    public function testBuscarTreatsLikeWildcardsLiterally(string $driver): void
    {
        $this->assertSame([], (new PersonaRepository($this->db($driver), Privacidad::propietario()))->buscar('%%%__'));
    }
}

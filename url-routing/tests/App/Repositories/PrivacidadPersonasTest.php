<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDePrivacidad;

/**
 * What a visitor sees of a living persona: masking, search, descendants and links; see PrivacidadRepositoriesTest for the rules.
 */
class PrivacidadPersonasTest extends PruebaDePrivacidad
{
    // --- the persona itself ----------------------------------------------------------

    #[DataProvider('drivers')]
    public function testAHiddenPersonaHasNoIdentifyingData(string $driver): void
    {
        $juan = (new PersonaRepository($this->db($driver), self::publica()))->find(self::JUAN);

        $this->assertSame(Privacidad::NOMBRE_OCULTO, $juan['nombres']);
        $this->assertSame('', $juan['apellidos']);
        foreach (['sexo', 'nacimiento', 'defuncion', 'lugar_nacimiento', 'grupo_id', 'grupo_apellido'] as $campo) {
            $this->assertNull($juan[$campo], $campo);
        }
        // The shape of the tree is kept: it names nobody.
        $this->assertSame(self::ANTONIO, (int)$juan['padre_id']);
        $this->assertSame(self::CARMEN, (int)$juan['madre_id']);
    }

    #[DataProvider('drivers')]
    public function testAVisiblePersonaKeepsEverythingButTheDayOfHerDates(string $driver): void
    {
        $antonio = (new PersonaRepository($this->db($driver), self::publica()))->find(self::ANTONIO);

        $this->assertSame('Antonio', $antonio['nombres']);
        $this->assertSame('García Fernández', $antonio['apellidos']);
        $this->assertSame('M', $antonio['sexo']);
        $this->assertSame('1898', $antonio['nacimiento']);
        $this->assertSame('1971', $antonio['defuncion']);
        $this->assertSame('es/ast/ovi', $antonio['lugar_nacimiento']);
        $this->assertSame('García', $antonio['grupo_apellido']);
    }

    #[DataProvider('drivers')]
    public function testTheOwnerSeesEveryoneUnmasked(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), Privacidad::propietario());

        foreach ([...self::VIVAS, ...self::FALLECIDAS] as $id) {
            $this->assertFalse($repo->find($id)['oculta'], (string)$id);
        }
        $this->assertSame('Carlos', $repo->find(self::CARLOS)['nombres']);
        $this->assertSame('1952-03-22', $repo->find(self::CARLOS)['nacimiento']);
    }

    /** A caller that forgets to say who is asking must get the visitor's view, not the owner's. */
    #[DataProvider('drivers')]
    public function testTheDefaultViewIsTheVisitors(string $driver): void
    {
        $this->assertTrue((new PersonaRepository($this->db($driver)))->find(self::CARLOS)['oculta']);
    }

    // --- searching and listing -------------------------------------------------------------

    /** Matching a living person by name, even to show a hidden row, would let anyone test whether they exist. */
    #[DataProvider('drivers')]
    public function testSearchNeverFindsLivingPeople(string $driver): void
    {
        $repo = new PersonaRepository($this->db($driver), self::publica());

        $this->assertSame([], $repo->buscar('carlos'));
        $this->assertSame([], $repo->buscar('García Martínez'));
        $this->assertSame([], $repo->buscar('lucía'));
        $this->assertSame([], $repo->buscar('persona viva'), 'the mask must not be searchable either');
        $this->assertEqualsCanonicalizing([self::JOSE, self::ANTONIO], self::ids($repo->buscar('garcía')));
        $this->assertEqualsCanonicalizing(self::FALLECIDAS, self::ids($repo->buscar('')));
    }

    #[DataProvider('drivers')]
    public function testDescendenciaKeepsTheShapeOfTheTreeButNamesNobodyAlive(string $driver): void
    {
        $filas = (new PersonaRepository($this->db($driver), self::publica()))->descendencia(self::JOSE);
        $porId = array_column($filas, null, 'id');

        $this->assertEqualsCanonicalizing(
            [self::ANTONIO, self::JUAN, self::ROSA, self::CARLOS, self::LUCIA],
            self::ids($filas)
        );
        $this->assertSame('Antonio', $porId[self::ANTONIO]['nombres']);
        foreach ([self::JUAN, self::ROSA, self::CARLOS, self::LUCIA] as $id) {
            $this->assertSame(Privacidad::NOMBRE_OCULTO, $porId[$id]['nombres']);
            $this->assertNull($porId[$id]['nacimiento']);
            $this->assertTrue($porId[$id]['oculta']);
        }
        // Hidden rows come last in their generation and in id order, so the order says nothing about them.
        $segunda = array_values(array_filter($filas, static fn(array $f): bool => (int)$f['generacion'] === 2));
        $this->assertSame([self::JUAN, self::ROSA], self::ids($segunda));
    }

    #[DataProvider('drivers')]
    public function testVinculosMaskLivingRelativesOfAVisiblePersona(string $driver): void
    {
        $filas = (new PersonaRepository($this->db($driver), self::publica()))->vinculos(self::ANTONIO);
        $hijos = array_values(array_filter($filas, static fn(array $f): bool => $f['relacion'] === 'hijo'));
        $padres = array_values(array_filter($filas, static fn(array $f): bool => $f['relacion'] === 'padre'));

        $this->assertEqualsCanonicalizing([self::JUAN, self::ROSA], self::ids($hijos));
        foreach ($hijos as $hijo) {
            $this->assertSame(Privacidad::NOMBRE_OCULTO, $hijo['nombres']);
            $this->assertNull($hijo['nacimiento']);
        }
        $this->assertSame('José', $padres[0]['nombres']);
    }
}

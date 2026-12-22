<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionPrivacidad;

/**
 * Una persona con una exclusión ACTIVA se oculta como cualquier otra oculta (mismo disfraz, y sigue en el árbol por
 * su id y el de sus padres); una pendiente, una rechazada y una revocada no ocultan a nadie. El dueño ve todo.
 *
 * Todas nacieron en 1850 y no están en ninguna colección: sin exclusión son visibles, así que lo que las
 * oculta aquí es solo la exclusión.
 */
final class ExclusionPrivacidadTest extends PruebaDeExclusionPrivacidad
{
    #[DataProvider('drivers')]
    public function testUnaExcluidaActivaSeEnmascaraComoCualquierOcultaYConservaSuLugarEnElArbol(string $driver): void
    {
        $db = $this->catalogo($driver);
        $this->excluir($db, self::PADRE);
        $repo = new PersonaRepository($db, Privacidad::publica(self::hoy()));

        $padre = $repo->find(self::PADRE);
        $this->assertNotNull($padre);
        $this->assertTrue((bool)$padre['oculta']);
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $padre['nombres'], 'nació en 1850: no se presume viva, y se ve como privada');
        $this->assertSame('', $padre['apellidos']);
        $this->assertNull($padre['sexo']);

        $hija = $repo->find(self::HIJA);
        $this->assertSame(self::PADRE, (int)$hija['padre_id'], 'la hija sigue colgando de su padre, que no se ve');
        $this->assertFalse((bool)$hija['oculta']);
        $this->assertSame('Hija', $hija['nombres']);
    }

    #[DataProvider('drivers')]
    public function testSoloUnaExclusionActivaOculta(string $driver): void
    {
        foreach (['pendiente', 'rechazada', 'revocada'] as $estado) {
            $db = $this->catalogo($driver);
            $this->excluir($db, self::PADRE, $estado);

            $padre = (new PersonaRepository($db, Privacidad::publica(self::hoy())))->find(self::PADRE);

            $this->assertFalse((bool)$padre['oculta'], "una exclusión {$estado} no oculta a nadie");
            $this->assertSame('Padre', $padre['nombres'], $estado);
        }
    }

    #[DataProvider('drivers')]
    public function testElDuenoLaVeConSuNombre(string $driver): void
    {
        $db = $this->catalogo($driver);
        $this->excluir($db, self::PADRE);

        $padre = (new PersonaRepository($db, Privacidad::propietario()))->find(self::PADRE);

        $this->assertFalse((bool)$padre['oculta']);
        $this->assertSame('Padre', $padre['nombres']);
    }

    #[DataProvider('drivers')]
    public function testUnaExcluidaNoSaleEnLaBusquedaNiEnElSitemap(string $driver): void
    {
        $db = $this->catalogo($driver);
        $this->excluir($db, self::PADRE);
        $publica = Privacidad::publica(self::hoy());

        $ids = array_map(static fn(array $f): int => (int)$f['id'], (new PersonaRepository($db, $publica))->buscar('Excluible'));
        $this->assertSame([self::HIJA, self::SIN_EXCLUSION], $ids, 'Padre, excluida, no está; las otras dos sí');

        $claves = (new SitemapRepository($db, $publica))->claves('10', 1);
        $this->assertNotContains((string)self::PADRE, $claves);
        $this->assertContains((string)self::HIJA, $claves);
    }

    #[DataProvider('drivers')]
    public function testLaFichaDeUnaExcluidaExisteComoLaDeCualquierOcultaYLaDeUnaInexistenteNo(string $driver): void
    {
        // Es el diseño del sitio para toda persona oculta (viva, privada, retirada): la página existe, para que un
        // enlace desde un árbol no se rompa, y solo trae el disfraz. Una excluida no se distingue de las demás
        // ocultas (lo prueba ExclusionEnTodasLasConsultasTest); sí se distingue de un id que no existe, que da 404.
        $db = $this->catalogo($driver);
        $this->excluir($db, self::PADRE);
        $repo = new PersonaRepository($db, Privacidad::publica(self::hoy()));

        $this->assertNotNull($repo->find(self::PADRE));
        $this->assertNull($repo->find(1_999_999_999));
    }
}

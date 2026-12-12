<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Una persona con una exclusión ACTIVA se oculta como cualquier otra oculta (mismo disfraz, y sigue en el árbol por
 * su id y el de sus padres); una pendiente, una rechazada y una revocada no ocultan a nadie. El dueño ve todo.
 *
 * Todas nacieron en 1850 y no están en ninguna colección: sin exclusión son visibles, así que lo que las
 * oculta aquí es solo la exclusión.
 */
class ExclusionPrivacidadTest extends TestCase
{
    private const PADRE = 1_000_000_001;
    private const HIJA = 1_000_000_002;
    private const SIN_EXCLUSION = 1_000_000_003;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    private static function hoy(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-10-09');
    }

    private function catalogo(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        foreach ([self::PADRE => 'Padre', self::HIJA => 'Hija', self::SIN_EXCLUSION => 'Libre'] as $id => $nombre) {
            $db->execute('INSERT INTO personas (id, nombres, apellidos, padre_id) VALUES (?, ?, ?, ?)', [$id, $nombre, 'Excluible', $id === self::HIJA ? self::PADRE : null]);
            $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [$id - 900_000_000]);
            $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [$id - 900_000_000, $id]);
        }

        return $db;
    }

    private function excluir(Database $db, int $persona, string $estado = 'activa'): void
    {
        $prueba = in_array($estado, ['activa', 'revocada'], true) ? 'Cédula vista.' : null;
        $razon = $estado === 'rechazada' ? 'otra' : null;
        $db->execute(
            'INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)'
            . " VALUES (?, ?, 'persona', 'otro', ?, ?, ?, '2026-01-10 10:00:00', '2026-01-10 10:00:00')",
            ["e-{$persona}-{$estado}", $persona, $prueba, $razon, $estado]
        );
    }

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

    #[DataProvider('drivers')]
    public function testLaBaseRechazaLoQueElEsquemaProhibe(string $driver): void
    {
        $db = $this->catalogo($driver);
        $insertar = static fn(string $persona, string $motivo, ?string $prueba, ?string $razon, string $estado): int => $db->execute(
            'INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)'
            . " VALUES ('x', {$persona}, 'persona', ?, ?, ?, ?, '2026-01-10 10:00:00', '2026-01-10 10:00:00')",
            [$motivo, $prueba, $razon, $estado]
        );

        // Cada rechazo, con su control positivo: la misma fila corregida solo en lo que se prueba, entra.
        $casos = [
            'una activa sin prueba' => [['1', 'otro', null, null, 'activa'], ['1', 'otro', 'prueba', null, 'activa']],
            'un motivo de texto libre' => [['1', 'es judío', null, null, 'pendiente'], ['1', 'seguridad', null, null, 'pendiente']],
            'una razón de texto libre' => [['1', 'otro', null, 'No es de esa religión', 'rechazada'], ['1', 'otro', null, 'duplicada', 'rechazada']],
            'una rechazada con prueba' => [['1', 'otro', 'prueba', 'otra', 'rechazada'], ['1', 'otro', null, 'otra', 'rechazada']],
            'una pendiente con razón' => [['1', 'otro', null, 'otra', 'pendiente'], ['1', 'otro', null, null, 'pendiente']],
            'una persona que no es positiva' => [['0', 'otro', null, null, 'pendiente'], ['1', 'otro', null, null, 'pendiente']],
        ];
        foreach ($casos as $caso => [$malo, $bueno]) {
            try {
                $insertar(...$malo);
                $this->fail("{$caso}: la base la aceptó");
            } catch (\PDOException) {
                // esperado
            }
            $insertar(...$bueno);
            $this->assertSame(1, (int)$db->fetchValue("SELECT COUNT(*) FROM exclusion WHERE id = 'x'"), "{$caso}: con el control positivo entra");
            $db->execute("DELETE FROM exclusion WHERE id = 'x'");
        }
    }

    public function testLaExpresionDeExcluidaSoloMiraElEstadoActivaYRechazaAliasInvalidos(): void
    {
        $sql = Privacidad::sqlExcluida('x');

        $this->assertSame("EXISTS (SELECT 1 FROM exclusion x_ex WHERE x_ex.persona_id = x.id AND x_ex.estado = 'activa')", $sql);
        $this->assertStringNotContainsString('motivo', $sql);
        $this->assertStringNotContainsString('prueba', $sql);
        $this->expectException(\InvalidArgumentException::class);
        Privacidad::sqlExcluida('x; DROP TABLE personas');
    }
}

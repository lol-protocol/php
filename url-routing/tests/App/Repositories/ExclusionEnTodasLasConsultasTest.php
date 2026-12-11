<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\OrganizacionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Repositories\Genealogy\RegistroRepository;
use App\Repositories\Genealogy\SitemapRepository;
use App\Repositories\Genealogy\SucesoRepository;
use App\Support\Datos\Database;
use App\Support\Dominio\GedcomExporter;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Una excluida activa tiene que quedar fuera de TODAS las consultas derivadas (búsqueda, apellidos, lugares,
 * organizaciones, sucesos, registros, árbol, GEDCOM y sitemap), no solo de la ficha. En vez de repetir cada
 * aserción, se compara con lo que ya está probado: ocultar a la misma persona con la marca `viva = TRUE`.
 * Lo que una consulta le devuelve a un visitante tiene que ser **idéntico** en los dos casos; si una consulta
 * nueva olvida la exclusión, esta prueba lo nota porque con la marca sí la oculta.
 *
 * José (6128473101) nació en 1868: sin la exclusión es visible, así que lo único que lo oculta aquí es ella.
 */
class ExclusionEnTodasLasConsultasTest extends TestCase
{
    private const JOSE = 6128473101;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    private static function publica(): Privacidad
    {
        return Privacidad::publica(new \DateTimeImmutable('2026-10-09'));
    }

    /** Lo que ve un visitante, consulta por consulta. */
    private function foto(Database $db): array
    {
        $p = self::publica();
        $ids = static fn(array $filas): array => array_map(static fn(array $f): int => (int)$f['id'], $filas);
        $grupo = new GrupoRepository($db, $p);
        $coleccion = new ColeccionRepository($db, $p);

        return [
            'persona' => (new PersonaRepository($db, $p))->find(self::JOSE),
            'busqueda por nombre' => $ids((new PersonaRepository($db, $p))->buscar('José')),
            'busqueda por apellido' => $ids((new PersonaRepository($db, $p))->buscar('García')),
            'grupo' => (int)$grupo->find(582317)['total_personas'],
            'red del apellido' => $ids($grupo->red(582317)),
            'dispersion del apellido' => $grupo->dispersion(582317),
            'lugar: nacidas' => $ids((new LugarRepository($db, $p))->personas('es/ast/ovi')),
            'lugar: sucesos' => $ids((new LugarRepository($db, $p))->sucesos('es/ast')),
            'sucesos' => $ids((new SucesoRepository($db, $p))->buscar('')),
            'suceso de su nacimiento' => (new SucesoRepository($db, $p))->find(412000001),
            'registros' => $ids((new RegistroRepository($db, $p))->buscar('')),
            'organizacion 10231' => $ids((new OrganizacionRepository($db, $p))->miembros(10231)),
            'organizacion 10232' => $ids((new OrganizacionRepository($db, $p))->miembros(10232)),
            'arbol' => $ids($coleccion->personas(1048293)),
            'gedcom' => str_replace(Privacidad::NOMBRE_PRIVADO, Privacidad::NOMBRE_OCULTO, (new GedcomExporter())->export($coleccion->personasParaExportar(1048293), 'Familia')),
            'sitemap personas' => (new SitemapRepository($db, $p))->claves('10', 1),
            'sitemap sucesos' => (new SitemapRepository($db, $p))->claves('9', 1),
        ];
    }

    /** Lo mismo, pero sin lo que solo cambia por el nombre del disfraz («Persona viva» o «Persona privada»). */
    private static function sinElDisfraz(array $foto): array
    {
        $foto['persona']['nombres'] = Privacidad::NOMBRE_OCULTO;

        return $foto;
    }

    #[DataProvider('drivers')]
    public function testUnaExcluidaQuedaFueraDeCadaConsultaComoUnaOcultaPorLaMarca(string $driver): void
    {
        $antes = $this->foto(TestDatabases::fresh($driver, 'genealogy', seed: true));

        $porMarca = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $porMarca->execute('UPDATE personas SET viva = TRUE WHERE id = ?', [self::JOSE]);

        $excluida = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $excluida->execute(
            "INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
             VALUES ('e-1', ?, 'persona', 'otro', 'Cédula vista.', NULL, 'activa', '2026-01-10 10:00:00', '2026-01-10 10:00:00')",
            [self::JOSE]
        );

        $conMarca = $this->foto($porMarca);
        $conExclusion = self::sinElDisfraz($this->foto($excluida));

        // El control: la marca sí cambia algo en cada consulta que la nombra, así que la comparación de abajo no es vacía.
        $this->assertNotSame($antes['gedcom'], $conMarca['gedcom']);
        $this->assertNotSame($antes['busqueda por nombre'], $conMarca['busqueda por nombre']);
        $this->assertNotSame($antes['sitemap personas'], $conMarca['sitemap personas']);
        $this->assertNotSame($antes['suceso de su nacimiento'], $conMarca['suceso de su nacimiento']);

        foreach ($conMarca as $consulta => $esperado) {
            $this->assertSame($esperado, $conExclusion[$consulta], "{$consulta}: una excluida debe verse como una oculta");
        }
    }

    #[DataProvider('drivers')]
    public function testUnaExclusionQueNoEstaActivaNoCambiaNingunaConsulta(string $driver): void
    {
        $antes = $this->foto(TestDatabases::fresh($driver, 'genealogy', seed: true));

        foreach (['pendiente' => [null, null], 'rechazada' => [null, 'otra'], 'revocada' => ['Cédula vista.', null]] as $estado => [$prueba, $razon]) {
            $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
            $db->execute(
                "INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
                 VALUES ('e-1', ?, 'persona', 'otro', ?, ?, ?, '2026-01-10 10:00:00', '2026-01-10 10:00:00')",
                [self::JOSE, $prueba, $razon, $estado]
            );

            $this->assertSame($antes, $this->foto($db), "una exclusión {$estado} no oculta a nadie");
        }
    }
}

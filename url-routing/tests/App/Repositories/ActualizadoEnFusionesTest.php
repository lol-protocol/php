<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\FusionGrupoRepository;
use App\Repositories\Genealogy\FusionRepository;
use App\Repositories\Genealogy\SupresionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeActualizadoEn;
use Tests\Support\TestDatabases;

/**
 * The date after merging personas or groups and after erasing a persona.
 */
class ActualizadoEnFusionesTest extends PruebaDeActualizadoEn
{
    #[DataProvider('drivers')]
    public function testMergingPersonasMovesTheDateOfTheOneThatStaysAndOfTheChildren(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, sexo) VALUES (?, 'Juan', 'García', 'M')", [self::DUPLICADO]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, padre_id) VALUES (?, 'Pedro', 'García', ?)", [self::HIJO_DEL_DUPLICADO, self::DUPLICADO]);

        (new FusionRepository($db))->fusionar(self::DUPLICADO, self::JUAN);

        $this->assertNotNull(self::fecha($db, 'personas', self::JUAN));
        $this->assertNotNull(self::fecha($db, 'personas', self::HIJO_DEL_DUPLICADO));
        $this->assertNull(self::fecha($db, 'personas', self::JOSE), 'an unrelated persona does not move');
    }

    #[DataProvider('drivers')]
    public function testMergingGroupsMovesTheDateOfTheOneThatStaysAndOfItsNewMembers(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO grupos (id, apellido) VALUES (?, 'Garcia')", [self::GARCIA_SIN_TILDE]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, grupo_id) VALUES (6128473192, 'Ana', 'Garcia', ?)", [self::GARCIA_SIN_TILDE]);

        (new FusionGrupoRepository($db))->fusionar(self::GARCIA_SIN_TILDE, self::GARCIA);

        $this->assertNotNull(self::fecha($db, 'grupos', self::GARCIA));
        $this->assertNotNull(self::fecha($db, 'personas', 6128473192));
        $this->assertNull(self::fecha($db, 'grupos', 582318), 'another group does not move');
        $this->assertNull(self::fecha($db, 'personas', self::JOSE), 'a member of the group that stayed does not move');
    }

    /** What loses something when a persona is erased is read again by a search engine: it is told the page changed. */
    #[DataProvider('drivers')]
    public function testErasingAPersonaMovesTheDateOfThePagesThatLoseSomething(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479801, 'Ella', 'Prueba'), (6128479802, 'Cónyuge', 'Prueba'), (6128479803, 'Ajena', 'Prueba')");
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, madre_id) VALUES (6128479804, 'Hijo', 'Prueba', 6128479801)");
        $db->ejecutar("INSERT INTO vinculos (persona_a, persona_b, tipo) VALUES (6128479801, 6128479802, 'conyuge')");
        $db->ejecutar("INSERT INTO organizaciones (id, nombre, tipo) VALUES (10998, 'Parroquia', 'parroquia'), (10997, 'Otra', 'parroquia')");
        $db->ejecutar("INSERT INTO organizacion_miembros (organizacion_id, persona_id, rol) VALUES (10998, 6128479801, 'feligresa')");

        (new SupresionRepository($db))->suprimir(6128479801);

        $this->assertNotNull(self::fecha($db, 'personas', 6128479804), 'her child');
        $this->assertNotNull(self::fecha($db, 'personas', 6128479802), 'her spouse');
        $this->assertNotNull(self::fecha($db, 'organizaciones', 10998), 'the organization she was in');
        $this->assertNull(self::fecha($db, 'personas', 6128479803), 'a persona who had nothing to do with her');
        $this->assertNull(self::fecha($db, 'organizaciones', 10997), 'an organization she was not in');
    }
}

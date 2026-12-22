<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\PersonaRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabases;

/** Un evento oculto por un participante vivo deja solo su año: en el resumen, las listas de lugares y la dispersión de apellidos. */
final class PrivacidadAnoOcultoTest extends PruebaDeNacimientoOculto
{

    #[DataProvider('drivers')]
    public function testAHiddenBirthLeavesOnlyItsYearOnThePersonasSummary(string $driver): void
    {
        $repo = new PersonaRepository($this->conNacimientoOculto($driver), self::publica());

        $nina = $repo->find(6128479200);

        $this->assertFalse($nina['oculta']);
        $this->assertSame('1950', $nina['nacimiento'], 'the day is gone, the year stays');
        $this->assertNull($nina['lugar_nacimiento'], 'and so is the place');
        $this->assertSame('1960-01-01', $nina['defuncion'], 'her death has no living participant, so it shows whole');
        $this->assertSame('1950', $repo->buscar('Fallecida')[0]['nacimiento'], 'every list reads it the same way');
    }

    #[DataProvider('drivers')]
    public function testAHiddenDeathLeavesOnlyItsYear(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479301, 'Hija', 'Declarante')");
        $this->suceso($db, 412999302, 'nacimiento', '1970-05-05', [6128479301]);
        $this->participa($db, 412000013, 6128479301, 'declarante'); // Antonio's death, 1977-01-18

        $antonio = (new PersonaRepository($db, self::publica()))->find(self::ANTONIO);

        $this->assertSame('1977', $antonio['defuncion']);
        $this->assertSame('1898-01-20', $antonio['nacimiento'], 'his birth has nobody who lives');
    }

    #[DataProvider('drivers')]
    public function testAHiddenEventWithoutADateStaysWithoutOne(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479330, 'Sin', 'Fecha')");
        $db->execute("INSERT INTO sucesos (id, tipo) VALUES (412999330, 'defuncion')");
        $this->participa($db, 412999330, 6128479330, 'principal');
        $this->participa($db, 412999330, self::ROSA, 'declarante');

        $this->assertNull((new PersonaRepository($db, self::publica()))->find(6128479330)['defuncion']);
    }

    #[DataProvider('drivers')]
    public function testThePlaceOfAHiddenBirthCountsInNoPlaceListNorSurnameDispersion(string $driver): void
    {
        $db = $this->conNacimientoOculto($driver);
        $privacidad = self::publica();

        $this->assertSame([self::CARMEN], self::ids((new LugarRepository($db, $privacidad))->personas('mx/jal/gdl')), 'Nina was born in Guadalajara, but nobody can tell');
        $this->assertSame(
            ['es/ast/ovi' => 2],
            array_map('intval', array_column((new GrupoRepository($db, $privacidad))->dispersion(582317), 'total', 'lugar_ruta'))
        );
    }
}

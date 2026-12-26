<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ColeccionRepository;
use App\Repositories\Genealogy\GrupoRepository;
use App\Repositories\Genealogy\LugarRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Siembra;
use Tests\Support\TestDatabases;

/** El papel de una persona en un evento: registrar la muerte de alguien no te mata, y un padre no nace donde nació su hijo. */
final class PrivacidadNacimientoOcultoTest extends PruebaDeNacimientoOculto
{

    /**
     * Only the persona an event is about, its `principal`, is born or dies in it. A
     * declarant at a death, a parent at a birth or a godparent were there; that is all.
     */
    #[DataProvider('drivers')]
    public function testRegisteringSomeonesDeathDoesNotMakeYouDead(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479300, 'Abuela', 'Fallecida'), (6128479301, 'Hija', 'Declarante')");
        Siembra::enArbolPublico($db);
        $this->suceso($db, 412999300, 'nacimiento', '1940-01-01', [6128479300]);
        $this->suceso($db, 412999301, 'defuncion', '1975-06-01', [6128479300]);
        $this->suceso($db, 412999302, 'nacimiento', '1970-05-05', [6128479301]);
        $this->participa($db, 412999301, 6128479301, 'declarante');
        $repo = new PersonaRepository($db, self::publica());

        $hija = $repo->find(6128479301);

        $this->assertTrue($hija['oculta'], 'she registered a death; she did not die');
        $this->assertSame(Privacidad::NOMBRE_OCULTO, $hija['nombres']);
        $this->assertNull($hija['nacimiento']);
        $this->assertNull($hija['defuncion'], "nor is the death she registered hers");
        $this->assertFalse($repo->find(6128479300)['oculta'], 'the one who did die stays visible');
        $this->assertSame([6128479300], self::ids($repo->buscar('Fallecida')));
        $this->assertSame([], $repo->buscar('Declarante'), 'and she cannot be found by name');
    }

    /** A dead persona's summary shows her own death, not an earlier one she took part in. */
    #[DataProvider('drivers')]
    public function testASummaryShowsTheDeathOfThePersonaNotOneSheTookPartIn(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $this->participa($db, 412000012, self::ANTONIO, 'declarante'); // he registered his father José's death (1941)
        $repo = new PersonaRepository($db, self::publica());

        $this->assertSame('1971', $repo->find(self::ANTONIO)['defuncion']);
        $this->assertSame('1941', $repo->find(self::JOSE)['defuncion']);

        $exportada = array_column((new ColeccionRepository($db, self::publica()))->personasParaExportar(1048293), null, 'id');
        $this->assertSame('1971', $exportada[self::ANTONIO]['defuncion'], 'the GEDCOM export reads it the same way');
    }

    /** A parent is not born where her child was: the places list the persona an event is about. */
    #[DataProvider('drivers')]
    public function testAParentIsNotBornWhereHerChildWas(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479310, 'Hijo', 'García Fernández')");
        Siembra::enArbolPublico($db);
        $this->suceso($db, 412999310, 'nacimiento', '1895-04-04', [6128479310]);
        $db->ejecutar("UPDATE sucesos SET lugar_ruta = 'mx/jal/gdl' WHERE id = 412999310");
        $this->participa($db, 412999310, self::MARIA, 'madre'); // María was born in Oviedo
        $this->participa($db, 412999310, self::JOSE, 'padre');  // so was José, a García
        $privacidad = self::publica();

        $this->assertEqualsCanonicalizing(
            [self::CARMEN, 6128479310],
            self::ids((new LugarRepository($db, $privacidad))->personas('mx/jal/gdl'))
        );
        $this->assertSame(
            ['es/ast/ovi' => 2],
            array_map('intval', array_column((new GrupoRepository($db, $privacidad))->dispersion(582317), 'total', 'lugar_ruta')),
            'José still counts once, where he was born'
        );
    }

    /** Deliberate: with no birth of her own, a parent is taken to be no younger than her child. */
    #[DataProvider('drivers')]
    public function testAParentWithNoBirthOfHerOwnIsHiddenWhileHerChildIs(string $driver): void
    {
        $db = TestDatabases::fresh($driver, 'genealogy', seed: true);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (6128479320, 'Madre', 'De Carlos'), (6128479321, 'Madre', 'De José')");
        Siembra::enArbolPublico($db);
        $this->participa($db, 412000010, 6128479320, 'madre'); // Carlos, born 1952
        $this->participa($db, 412000001, 6128479321, 'madre'); // José, born 1868
        $repo = new PersonaRepository($db, self::publica());

        $this->assertTrue($repo->find(6128479320)['oculta']);
        $this->assertFalse($repo->find(6128479321)['oculta']);
        $this->assertNull($repo->find(6128479321)['nacimiento'], "and her summary does not borrow her child's birth");
    }
}

<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\SupresionRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** Lo que se guarda de una persona y dónde se la menciona: el acceso, el texto libre y suprimirla otra vez tras restaurar una copia. */
final class SupresionMencionesRepositoryTest extends PruebaDeSupresionRepository
{

    #[DataProvider('drivers')]
    public function testAccessListsWhatIsHeldAndNothingOfHerRelativesBeyondCounts(string $driver): void
    {
        $acceso = (new SupresionRepository($this->mundo($driver)))->acceso(self::ELLA);

        $this->assertSame('Rosa Elena', $acceso['persona']['nombres']);
        $this->assertArrayNotHasKey('padre_id', $acceso['persona'], 'a relative is a count, not an id');
        $this->assertSame(['padre' => false, 'madre' => false, 'hijos' => 1, 'otros_vinculos' => 1], $acceso['familiares']);
        $this->assertEqualsCanonicalizing([self::NACIMIENTO, self::MATRIMONIO], array_map('intval', array_column($acceso['sucesos'], 'id')));
        $this->assertSame([self::REGISTRO], array_map('intval', array_column($acceso['registros'], 'id')));
        $this->assertSame([['id' => 1000999, 'nombre' => 'Familia', 'publica' => true]], $acceso['colecciones']);
        $this->assertSame('feligresa', $acceso['organizaciones'][0]['rol']);
        $this->assertSame([6128479699], $acceso['ids_que_redirigen_a_ella']);

        $json = json_encode($acceso, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('Cónyuge', $json, 'the spouse\'s name is the spouse\'s data');
        $this->assertStringNotContainsString('Hijo', $json);
        $this->assertStringNotContainsString('ella@example.com', $json, 'who asked for a retiro is the requester\'s data');
        $this->assertStringNotContainsString('Soy yo', $json);
        $this->assertSame([1], array_map('intval', array_column($acceso['pedidos_de_retiro'], 'id')), 'but that there is one is hers to know');
    }

    #[DataProvider('drivers')]
    public function testAccessToAMissingPersonaIsNull(string $driver): void
    {
        $this->assertNull((new SupresionRepository($this->mundo($driver)))->acceso(6128479777));
    }

    // --- suprimir ---------------------------------------------------------------------

    #[DataProvider('drivers')]
    public function testMentionsFindTheNameInFreeTextIgnoringCaseAndAccents(string $driver): void
    {
        $db = $this->mundo($driver);
        $db->execute("UPDATE sucesos SET descripcion = 'Padrino: rosa ELENA quintana soto' WHERE id = ?", [self::MATRIMONIO]);
        $db->execute("UPDATE registros SET titulo = 'Bautizo de Rosa Quintana' WHERE id = ?", [self::REGISTRO]);
        $db->execute("UPDATE colecciones SET descripcion = 'Los Quintana de Oaxaca' WHERE id = 1000999");
        $repo = new SupresionRepository($db);

        $menciones = $repo->menciones('Rosa Elena', 'Quintana Soto');

        $this->assertSame([self::MATRIMONIO], $menciones['sucesos.descripcion']['ids'], 'the whole name, in other case');
        $this->assertSame([self::REGISTRO], $menciones['registros.titulo']['ids'], 'first given name and first surname');
        $this->assertArrayNotHasKey('colecciones.descripcion', $menciones, 'a surname alone is not a mention of her');
        $this->assertArrayNotHasKey('sucesos.id', $menciones);
    }

    #[DataProvider('drivers')]
    public function testMentionsOfAShortNameLookForNothingInsteadOfEverything(string $driver): void
    {
        $this->assertSame([], (new SupresionRepository($this->mundo($driver)))->menciones('', ''));
    }

    // --- reaplicar --------------------------------------------------------------------

    #[DataProvider('drivers')]
    public function testErasingAgainAfterRestoringABackup(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new SupresionRepository($db);
        $this->assertSame([], $repo->volvieron(), 'nobody has been erased yet');
        $repo->suprimir(self::ELLA);
        $this->assertSame([], $repo->volvieron(), 'and she is not back');

        // The backup brings her back, with an event and a membership.
        $db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Rosa Elena', 'Quintana Soto')", [self::ELLA]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::MATRIMONIO, self::ELLA]);
        $db->execute('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (1000999, ?)', [self::ELLA]);
        $this->assertSame([self::ELLA], $repo->volvieron());

        $this->assertSame([self::ELLA], $repo->reaplicar());

        $this->assertNull($db->fetchOne('SELECT id FROM personas WHERE id = ?', [self::ELLA]));
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM coleccion_personas'));
        $this->assertSame([], $repo->volvieron());
        $this->assertSame(1, self::cuantas($db, 'SELECT COUNT(*) FROM supresiones_persona'), 'one record, not two');
        $this->assertSame([], $repo->reaplicar(), 'nothing left to do');
    }

    // --- rectificar -------------------------------------------------------------------
}

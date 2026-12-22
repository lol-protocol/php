<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\SupresionRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** La supresión de una persona: se borra de todas partes, se conserva lo que no es suyo y el registro no lleva su nombre. */
final class SupresionRepositoryTest extends PruebaDeSupresionRepository
{

    #[DataProvider('drivers')]
    public function testErasingRemovesHerEverywhereAndKeepsWhatIsNotHers(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new SupresionRepository($db);
        $previsto = $repo->resumen(self::ELLA);

        $hecho = $repo->suprimir(self::ELLA, 1);

        $this->assertSame($previsto, $hecho, 'what the dry run said is what was done');
        $this->assertSame(
            ['sucesos_que_se_borran' => 1, 'sucesos_compartidos_que_se_conservan' => 1, 'enlaces_a_registros_que_se_quitan' => 1,
                'vinculos' => 1, 'hijos_que_pierden_el_enlace' => 1, 'organizacion_miembros' => 1, 'coleccion_personas' => 1, 'persona_alias' => 1, 'entregas_persona' => 1],
            $hecho
        );
        $this->assertNull($db->fetchOne('SELECT id FROM personas WHERE id = ?', [self::ELLA]), 'her row is gone');
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM suceso_participantes WHERE persona_id = ?', [self::ELLA]));
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM sucesos WHERE id = ?', [self::NACIMIENTO]), 'the event only she was in is gone');
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM registro_sucesos WHERE suceso_id = ?', [self::NACIMIENTO]));
        $this->assertSame(1, self::cuantas($db, 'SELECT COUNT(*) FROM registros WHERE id = ?', [self::REGISTRO]), 'the record stays: it is a document, a person reads its text');
        $this->assertSame(1, self::cuantas($db, 'SELECT COUNT(*) FROM sucesos WHERE id = ?', [self::MATRIMONIO]), 'the shared event stays');
        $this->assertSame(
            [self::CONYUGE],
            array_map('intval', array_column($db->fetchAll('SELECT persona_id FROM suceso_participantes WHERE suceso_id = ?', [self::MATRIMONIO]), 'persona_id')),
            'with her taken off'
        );
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM vinculos'));
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM coleccion_personas'));
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM organizacion_miembros'));
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM persona_alias'));
        $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM entregas_persona WHERE persona_id = ?', [self::ELLA]), 'her deliveries go with her: the link shows nothing anyway');
        $this->assertSame(1, self::cuantas($db, 'SELECT COUNT(*) FROM entregas_persona WHERE persona_id = ?', [self::OTRA]), 'and the one of someone else stays'); 

        $hijo = $db->fetchOne('SELECT padre_id, madre_id FROM personas WHERE id = ?', [self::HIJO]);
        $this->assertNotNull($hijo, 'her child keeps their row');
        $this->assertNull($hijo['madre_id'], 'and loses the link to her');
        $this->assertNotNull($db->fetchOne('SELECT id FROM personas WHERE id = ?', [self::CONYUGE]));
        $this->assertNotNull($db->fetchOne('SELECT id FROM personas WHERE id = ?', [self::OTRA]));
    }

    #[DataProvider('drivers')]
    public function testTheRecordOfAnErasureHasNoNameOnIt(string $driver): void
    {
        $db = $this->mundo($driver);
        (new SupresionRepository($db))->suprimir(self::ELLA, 1);

        $fila = $db->fetchOne('SELECT * FROM supresiones_persona');

        $this->assertSame(self::ELLA, (int)$fila['id']);
        $this->assertSame(1, (int)$fila['pedido_id']);
        $this->assertNotEmpty($fila['suprimida_en']);
        $this->assertStringNotContainsString('Rosa', json_encode($fila, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString('Quintana', json_encode($fila, JSON_THROW_ON_ERROR));
        $this->assertSame(1, json_decode((string)$fila['resumen'], true, flags: JSON_THROW_ON_ERROR)['sucesos_que_se_borran']);
    }

    #[DataProvider('drivers')]
    public function testErasingAPersonaThatDoesNotExistFails(string $driver): void
    {
        $this->expectException(\DomainException::class);

        (new SupresionRepository($this->mundo($driver)))->suprimir(6128479777);
    }

    /** A pedido about someone else, or one that does not exist, is refused before anything is touched. */
    #[DataProvider('drivers')]
    public function testAWrongPedidoStopsEverythingBeforeTheFirstDelete(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new SupresionRepository($db);

        foreach ([2, 99] as $pedido) {
            try {
                $repo->suprimir(self::ELLA, $pedido);
                $this->fail("pedido {$pedido} should have been refused");
            } catch (\DomainException) {
                $this->assertNotNull($db->fetchOne('SELECT id FROM personas WHERE id = ?', [self::ELLA]), "pedido {$pedido}: she is still there");
                $this->assertSame(0, self::cuantas($db, 'SELECT COUNT(*) FROM supresiones_persona'), "pedido {$pedido}: nothing recorded");
                $this->assertSame(3, self::cuantas($db, 'SELECT COUNT(*) FROM suceso_participantes'), "pedido {$pedido}: nothing deleted");
            }
        }
    }

    #[DataProvider('drivers')]
    public function testErasingWorksWithoutAPedido(string $driver): void
    {
        $db = $this->mundo($driver);

        (new SupresionRepository($db))->suprimir(self::ELLA);

        $this->assertNull($db->fetchValue('SELECT pedido_id FROM supresiones_persona WHERE id = ?', [self::ELLA]));
    }

    // --- menciones --------------------------------------------------------------------
}

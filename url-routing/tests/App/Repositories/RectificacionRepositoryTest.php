<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\RectificacionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeRectificacionRepository;

/**
 * Correcting one field of a persona: nothing is left behind without confirming, and confirming records the field and never the values.
 */
class RectificacionRepositoryTest extends PruebaDeRectificacionRepository
{
    #[DataProvider('drivers')]
    public function testWithoutConfirmingNothingIsLeftBehindButTheReportIsTheRealOne(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new RectificacionRepository($db);

        $r = $repo->rectificar(self::ELLA, 'personas.apellidos', 'García Quintana', pedido: 1);

        $this->assertSame(['campo' => 'personas.apellidos', 'aplicada' => false, 'antes_oculta' => false, 'despues_oculta' => false, 'correccion' => null, 'aviso_grupo' => null], $r);
        $this->assertSame('García Soto', self::valor($db, 'SELECT apellidos FROM personas WHERE id = ?', [self::ELLA]));
        $this->assertNull(self::valor($db, 'SELECT actualizado_en FROM personas WHERE id = ?', [self::ELLA]));
        $this->assertSame(0, (int)self::valor($db, 'SELECT COUNT(*) FROM rectificaciones_persona'));
    }

    #[DataProvider('drivers')]
    public function testConfirmingChangesOneRowStampsItAndRecordsTheFieldWithoutTheValues(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new RectificacionRepository($db);

        $r = $repo->rectificar(self::ELLA, 'personas.apellidos', 'García Quintana', pedido: 1, aplicar: true);

        $this->assertTrue($r['aplicada']);
        $this->assertSame(1, $r['correccion']);
        $this->assertSame('García Quintana', self::valor($db, 'SELECT apellidos FROM personas WHERE id = ?', [self::ELLA]));
        $this->assertNotNull(self::valor($db, 'SELECT actualizado_en FROM personas WHERE id = ?', [self::ELLA]), 'the page changed: its lastmod moves');
        $fila = $db->fetchOne('SELECT persona_id, que, pedido_id FROM rectificaciones_persona');
        $this->assertSame([self::ELLA, 'personas.apellidos', 1], [(int)$fila['persona_id'], $fila['que'], (int)$fila['pedido_id']]);
        $this->assertStringNotContainsString('Quintana', json_encode($db->fetchAll('SELECT * FROM rectificaciones_persona'), JSON_THROW_ON_ERROR));
        $this->assertSame('Esposo', self::valor($db, 'SELECT apellidos FROM personas WHERE id = ?', [self::OTRA]), 'nobody else changed');
    }
}

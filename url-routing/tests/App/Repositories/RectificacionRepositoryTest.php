<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\RectificacionRepository;
use PHPUnit\Framework\Attributes\DataProvider;

/** Rectificaciones: sin confirmar no queda nada, y confirmar cambia una fila, la sella y anota el campo sin los valores. */
final class RectificacionRepositoryTest extends PruebaDeRectificacionRepository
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

    #[DataProvider('drivers')]
    public function testAChangeOfTheSurnameThatLeavesItsGrupoIsFlagged(string $driver): void
    {
        $r = (new RectificacionRepository($this->mundo($driver)))->rectificar(self::ELLA, 'personas.apellidos', 'Pérez Soto');

        $this->assertSame('Sigue en el grupo «García», que ya no está en sus apellidos: revisa personas.grupo_id.', $r['aviso_grupo']);
    }

    #[DataProvider('drivers')]
    public function testACorrectionThatMakesHerPassForALivingPersonSaysSo(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new RectificacionRepository($db);
        $reciente = date('Y-m-d', strtotime('-20 years'));

        $simulada = $repo->rectificar(self::ELLA, 'sucesos.fecha', $reciente, suceso: self::NACIMIENTO);
        $this->assertSame([false, true], [$simulada['antes_oculta'], $simulada['despues_oculta']], 'a birth 20 years ago with no death: presumed alive, so hidden');
        $this->assertSame('1850-03-04', substr((string)self::valor($db, 'SELECT fecha FROM sucesos WHERE id = ?', [self::NACIMIENTO]), 0, 10), 'the simulation changed nothing');

        $hecha = $repo->rectificar(self::ELLA, 'sucesos.fecha', $reciente, suceso: self::NACIMIENTO, aplicar: true);
        $this->assertSame([false, true], [$hecha['antes_oculta'], $hecha['despues_oculta']]);
        $this->assertSame($reciente, substr((string)self::valor($db, 'SELECT fecha FROM sucesos WHERE id = ?', [self::NACIMIENTO]), 0, 10));
        $this->assertNotNull(self::valor($db, 'SELECT actualizado_en FROM sucesos WHERE id = ?', [self::NACIMIENTO]));
        $this->assertNull(self::valor($db, 'SELECT actualizado_en FROM personas WHERE id = ?', [self::ELLA]), 'the persona row did not change');
    }
}

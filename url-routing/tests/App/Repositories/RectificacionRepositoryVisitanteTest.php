<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\RectificacionRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeRectificacionRepository;

/**
 * What a correction changes for a visitor: the surname group, passing for a living persona, and the sex and description of her own event.
 */
class RectificacionRepositoryVisitanteTest extends PruebaDeRectificacionRepository
{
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

    #[DataProvider('drivers')]
    public function testTheSexAndTheDescriptionOfHerOwnEventCanBeCorrected(string $driver): void
    {
        $db = $this->mundo($driver);
        $repo = new RectificacionRepository($db);

        $repo->rectificar(self::ELLA, 'personas.sexo', 'X', aplicar: true);
        $repo->rectificar(self::ELLA, 'sucesos.descripcion', 'Nació en la casa de su abuela', suceso: self::NACIMIENTO, aplicar: true);
        $repo->rectificar(self::ELLA, 'personas.nombres', '  Rosa Elena María  ', aplicar: true);

        $this->assertSame('X', trim((string)self::valor($db, 'SELECT sexo FROM personas WHERE id = ?', [self::ELLA])));
        $this->assertSame('Nació en la casa de su abuela', self::valor($db, 'SELECT descripcion FROM sucesos WHERE id = ?', [self::NACIMIENTO]));
        $this->assertSame('Rosa Elena María', self::valor($db, 'SELECT nombres FROM personas WHERE id = ?', [self::ELLA]), 'trimmed');
        $this->assertSame(3, (int)self::valor($db, 'SELECT COUNT(*) FROM rectificaciones_persona'));
    }
}

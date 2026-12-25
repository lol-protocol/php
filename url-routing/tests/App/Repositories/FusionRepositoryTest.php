<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\FusionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeFusionRepository;

/**
 * Merging a duplicated persona: the summary, moving everything and filling the gaps.
 */
class FusionRepositoryTest extends PruebaDeFusionRepository
{
    #[DataProvider('drivers')]
    public function testResumenCountsWhatWouldMoveWithoutChangingAnything(string $driver): void
    {
        $db = $this->conDuplicado($driver);

        $this->assertSame(
            ['hijos' => 1, 'vinculos' => 2, 'suceso_participantes' => 1, 'organizacion_miembros' => 1, 'coleccion_personas' => 1,
                'exclusion' => 0, 'solicitudes_persona' => 0, 'rectificaciones_persona' => 0, 'pedidos_retiro' => 0, 'alias' => 1],
            (new FusionRepository($db))->resumen(self::DUPLICADO)
        );
        $this->assertSame(1, (int)$db->fetchValue('SELECT COUNT(*) FROM personas WHERE id = ?', [self::DUPLICADO]));
    }

    #[DataProvider('drivers')]
    public function testFusionarMovesEverythingAndLeavesAnAlias(string $driver): void
    {
        $db = $this->conDuplicado($driver);
        $valor = static fn(string $sql, array $p = []): int => (int)$db->fetchValue($sql, $p);

        (new FusionRepository($db))->fusionar(self::DUPLICADO, self::JUAN);

        $this->assertSame(0, $valor('SELECT COUNT(*) FROM personas WHERE id = ?', [self::DUPLICADO]));
        $this->assertSame(self::JUAN, $valor('SELECT padre_id FROM personas WHERE id = ?', [self::HIJO_DEL_DUPLICADO]), 'children');
        $this->assertSame(1, $valor("SELECT COUNT(*) FROM vinculos WHERE persona_a = ? AND persona_b = ? AND tipo = 'otro'", [self::JUAN, self::MANUEL]));
        $this->assertSame(1, $valor("SELECT COUNT(*) FROM vinculos WHERE tipo = 'conyuge' AND ((persona_a = ? AND persona_b = ?) OR (persona_a = ? AND persona_b = ?))",
            [self::JUAN, self::ELENA, self::ELENA, self::JUAN]), 'a link both had is kept once');
        $this->assertSame(1, $valor("SELECT COUNT(*) FROM suceso_participantes WHERE suceso_id = 412000001 AND persona_id = ? AND rol = 'testigo'", [self::JUAN]));
        $this->assertSame(1, $valor('SELECT COUNT(*) FROM organizacion_miembros WHERE organizacion_id = 10232 AND persona_id = ?', [self::JUAN]), 'not duplicated');
        $this->assertSame(1, $valor('SELECT COUNT(*) FROM coleccion_personas WHERE coleccion_id = 1048293 AND persona_id = ?', [self::JUAN]), 'not duplicated');
        foreach (['vinculos WHERE persona_a = ? OR persona_b = ?', 'suceso_participantes WHERE persona_id = ? OR persona_id = ?',
            'organizacion_miembros WHERE persona_id = ? OR persona_id = ?', 'coleccion_personas WHERE persona_id = ? OR persona_id = ?'] as $donde) {
            $this->assertSame(0, $valor("SELECT COUNT(*) FROM {$donde}", [self::DUPLICADO, self::DUPLICADO]), $donde);
        }

        $personas = new PersonaRepository($db, Privacidad::propietario());
        $this->assertSame(self::JUAN, $personas->aliasDe(self::DUPLICADO));
        $this->assertSame(self::JUAN, $personas->aliasDe(self::ALIAS_VIEJO), 'an older alias follows along');
    }

    #[DataProvider('drivers')]
    public function testFusionarFillsTheGapsOfTheOneThatStays(string $driver): void
    {
        $db = $this->conDuplicado($driver);

        (new FusionRepository($db))->fusionar(self::DUPLICADO, self::JUAN);

        $this->assertFalse((new PersonaRepository($db, Privacidad::propietario()))->marcaViva(self::JUAN), 'Juan had no viva mark: he takes the duplicate\'s');
        $this->assertSame(6128473103, (int)$db->fetchValue('SELECT padre_id FROM personas WHERE id = ?', [self::JUAN]), 'but keeps his own father');
    }
}

<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeExclusionPrivacidad;

/** Lo que la base y la expresión de «excluida» no dejan pasar: filas incoherentes, texto libre y alias inválidos. */
final class ExclusionRechazosDeLaBaseTest extends PruebaDeExclusionPrivacidad
{
    #[DataProvider('drivers')]
    public function testLaBaseRechazaLoQueElEsquemaProhibe(string $driver): void
    {
        $db = $this->catalogo($driver);
        $insertar = static fn(string $persona, string $motivo, ?string $prueba, ?string $razon, string $estado): int => $db->execute(
            'INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)'
            . " VALUES ('x', {$persona}, 'persona', ?, ?, ?, ?, '2026-01-10 10:00:00', '2026-01-10 10:00:00')",
            [$motivo, $prueba, $razon, $estado]
        );

        // Cada rechazo, con su control positivo: la misma fila corregida solo en lo que se prueba, entra.
        $casos = [
            'una activa sin prueba' => [['1', 'otro', null, null, 'activa'], ['1', 'otro', 'prueba', null, 'activa']],
            'un motivo de texto libre' => [['1', 'es judío', null, null, 'pendiente'], ['1', 'seguridad', null, null, 'pendiente']],
            'una razón de texto libre' => [['1', 'otro', null, 'No es de esa religión', 'rechazada'], ['1', 'otro', null, 'duplicada', 'rechazada']],
            'una rechazada con prueba' => [['1', 'otro', 'prueba', 'otra', 'rechazada'], ['1', 'otro', null, 'otra', 'rechazada']],
            'una pendiente con razón' => [['1', 'otro', null, 'otra', 'pendiente'], ['1', 'otro', null, null, 'pendiente']],
            'una persona que no es positiva' => [['0', 'otro', null, null, 'pendiente'], ['1', 'otro', null, null, 'pendiente']],
        ];
        foreach ($casos as $caso => [$malo, $bueno]) {
            try {
                $insertar(...$malo);
                $this->fail("{$caso}: la base la aceptó");
            } catch (\PDOException) {
                // esperado
            }
            $insertar(...$bueno);
            $this->assertSame(1, (int)$db->fetchValue("SELECT COUNT(*) FROM exclusion WHERE id = 'x'"), "{$caso}: con el control positivo entra");
            $db->execute("DELETE FROM exclusion WHERE id = 'x'");
        }
    }

    public function testLaExpresionDeExcluidaSoloMiraElEstadoYElBloqueoYRechazaAliasInvalidos(): void
    {
        $sql = Privacidad::sqlExcluida('x');

        $this->assertSame(
            "EXISTS (SELECT 1 FROM exclusion x_ex WHERE x_ex.persona_id = x.id AND x_ex.estado IN ('pendiente', 'activa')"
            . " AND (x_ex.estado = 'activa' OR EXISTS (SELECT 1 FROM exclusion_bloqueo x_bl"
            . ' WHERE x_bl.exclusion_id = x_ex.id AND x_bl.aplicado_en IS NOT NULL)))',
            preg_replace('/\s+/', ' ', $sql)
        );
        $this->assertStringNotContainsString('motivo', $sql);
        $this->assertStringNotContainsString('prueba', $sql);
        $this->expectException(\InvalidArgumentException::class);
        Privacidad::sqlExcluida('x; DROP TABLE personas');
    }
}

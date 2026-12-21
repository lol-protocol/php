<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;
use PersonasEspeciales\TipoEvento;

/**
 * El historial `exclusion_evento` del módulo contra el del sitio (migración 017): las columnas que comparten, la lista de
 * `tipo` contra `TipoEvento` y las filas que aceptan. La clave cambia a propósito: aquí una identidad, en el sitio
 * `(exclusion_id, orden)`; y aquí un trigger impide editarlo, que el sitio no puede tener (su Migrator no admite
 * cuerpos procedurales). Lo común está en PruebaDelEsquemaDelSitio.
 */
final class EsquemaDelSitioHistorialTest extends PruebaDelEsquemaDelSitio
{
    use ConBaseLimpia;

    private const COLUMNAS_DEL_HISTORIAL = ['exclusion_id', 'tipo', 'actor', 'ocurrido_en'];

    public function testElHistorialTieneLasMismasColumnasQueComparte(): void
    {
        $modulo = $this->columnas($this->pdo, 'public', 'exclusion_evento', self::COLUMNAS_DEL_HISTORIAL);
        $sitio = $this->columnas($this->sitio, self::ESQUEMA, 'exclusion_evento', self::COLUMNAS_DEL_HISTORIAL);

        $this->assertCount(count(self::COLUMNAS_DEL_HISTORIAL), $modulo, 'El módulo debe tener las cuatro columnas.');
        $this->assertSame($modulo, $sitio);
    }

    public function testLosTiposDelHistorialDeLasDosBasesSonExactamenteTipoEvento(): void
    {
        $esperados = self::valores(TipoEvento::class);

        $this->assertSame($esperados, $this->permitidos($this->pdo, 'public', 'tipo', 'exclusion_evento'), 'módulo');
        $this->assertSame($esperados, $this->permitidos($this->sitio, self::ESQUEMA, 'tipo', 'exclusion_evento'), 'sitio');
    }

    /** Un evento en la tabla dada, colgado de una solicitud que se crea en la misma transacción; todo se deshace. */
    private function entraEvento(PDO $pdo, string $esquema, array $evento, bool $conOrden): bool
    {
        $pdo->beginTransaction();
        try {
            $pdo->exec(
                "INSERT INTO {$esquema}.exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
                 VALUES ('s-1', 7, 'persona', 'otro', NULL, NULL, 'pendiente', '2026-01-10 10:00:00', '2026-01-10 10:00:00')"
            );
            $columnas = $conOrden ? 'exclusion_id, orden, tipo, actor, ocurrido_en' : 'exclusion_id, tipo, actor, ocurrido_en';
            $marcas = $conOrden ? ":exclusion, 1, :tipo, :actor, '2026-01-10 10:00:00'" : ":exclusion, :tipo, :actor, '2026-01-10 10:00:00'";
            $pdo->prepare("INSERT INTO {$esquema}.exclusion_evento ({$columnas}) VALUES ({$marcas})")->execute($evento);

            return true;
        } catch (PDOException) {
            return false;
        } finally {
            $pdo->rollBack();
        }
    }

    public function testLasDosAceptanYRechazanLosMismosEventos(): void
    {
        $eventos = [];
        foreach ([...self::valores(TipoEvento::class), 'es judío', ''] as $tipo) {
            $eventos[] = ['exclusion' => 's-1', 'tipo' => $tipo, 'actor' => 'a-1'];
        }
        foreach (['', '   ', 'a', str_repeat('a', 64), str_repeat('a', 65)] as $actor) {
            $eventos[] = ['exclusion' => 's-1', 'tipo' => 'solicitada', 'actor' => $actor];
        }
        $eventos[] = ['exclusion' => 'no-existe', 'tipo' => 'solicitada', 'actor' => 'a-1'];

        $entran = 0;
        foreach ($eventos as $i => $evento) {
            $enElModulo = $this->entraEvento($this->pdo, 'public', $evento, false);
            $enElSitio = $this->entraEvento($this->sitio, self::ESQUEMA, $evento, true);

            $this->assertSame($enElModulo, $enElSitio, "evento {$i}: " . json_encode($evento, JSON_UNESCAPED_UNICODE));
            $entran += (int)$enElModulo;
        }
        // Entran los cuatro tipos, un actor de 1 y uno de 64 caracteres; no entra nada más.
        $this->assertSame(count(TipoEvento::cases()) + 2, $entran);
    }

    public function testElCambioDeUnaHoraAnteriorAlAltaSeRechazaEnLasDos(): void
    {
        $sql = static fn(string $tabla): string => "INSERT INTO {$tabla} (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
             VALUES ('x', 7, 'persona', 'otro', NULL, NULL, 'pendiente', '2026-01-10 10:00:00', '2026-01-09 10:00:00')";

        foreach ([[$this->pdo, 'public.exclusion'], [$this->sitio, self::ESQUEMA . '.exclusion']] as [$pdo, $tabla]) {
            try {
                $pdo->exec($sql($tabla));
                $this->fail("{$tabla} aceptó un cambio anterior al alta");
            } catch (PDOException $e) {
                $this->assertStringContainsString('check', strtolower($e->getMessage()), $tabla);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * La tabla del historial de exclusiones (migración 017) en los dos motores: acepta lo que debe, rechaza en la base
 * lo que no (un tipo fuera de la lista, un actor vacío o demasiado largo, un orden que no es positivo, una solicitud
 * que no existe, el mismo orden dos veces), y lo que lleva no cambia la visibilidad de nadie.
 */
class ExclusionEventoEsquemaTest extends TestCase
{
    private const HORA = '2026-01-10 10:00:00';

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    private function conSolicitud(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute(
            "INSERT INTO exclusion (id, persona_id, solicitante, motivo, estado, creada_en, cambiada_en)
             VALUES ('s-1', 1000000001, 'persona', 'otro', 'pendiente', ?, ?)",
            [self::HORA, self::HORA]
        );

        return $db;
    }

    private function evento(Database $db, string $exclusion = 's-1', int $orden = 1, string $tipo = 'solicitada', string $actor = 'a-1'): void
    {
        $db->execute(
            'INSERT INTO exclusion_evento (exclusion_id, orden, tipo, actor, ocurrido_en) VALUES (?, ?, ?, ?, ?)',
            [$exclusion, $orden, $tipo, $actor, self::HORA]
        );
    }

    #[DataProvider('drivers')]
    public function testAceptaLosCuatroTiposYLosEventosSeNumeranPorSolicitud(string $driver): void
    {
        $db = $this->conSolicitud($driver);
        foreach (['solicitada', 'verificada', 'revocada'] as $i => $tipo) {
            $this->evento($db, 's-1', $i + 1, $tipo);
        }
        $this->evento($db, 's-1', 4, 'rechazada'); // la base no sigue el estado: eso lo hace el repositorio

        $this->assertSame(
            ['solicitada', 'verificada', 'revocada', 'rechazada'],
            array_column($db->fetchAll('SELECT tipo FROM exclusion_evento WHERE exclusion_id = ? ORDER BY orden', ['s-1']), 'tipo')
        );
    }

    /**
     * Los valores que cada motor deja pasar en `tipo`, leídos de su propio catálogo (no probados uno a uno: un valor
     * de más en la lista no lo encuentra ninguna lista de candidatos).
     */
    #[DataProvider('drivers')]
    public function testLaListaDeTiposEsExactamenteLaDeLosCuatroHechos(string $driver): void
    {
        $db = $this->conSolicitud($driver);
        $definiciones = $driver === 'sqlite'
            ? array_column($db->fetchAll("SELECT sql FROM sqlite_master WHERE name = 'exclusion_evento'"), 'sql')
            : array_column($db->fetchAll(
                "SELECT pg_get_constraintdef(oid) AS def FROM pg_constraint
                  WHERE conrelid = 'exclusion_evento'::regclass AND contype = 'c' AND pg_get_constraintdef(oid) LIKE '%tipo%'"
            ), 'def');

        preg_match_all("/'([a-z_]+)'/", implode(' ', $definiciones), $m);
        $valores = array_values(array_unique($m[1]));
        sort($valores);

        $this->assertSame(['rechazada', 'revocada', 'solicitada', 'verificada'], $valores, $driver);
    }

    /** @return array<string, array{array<string, int|string>}> */
    public static function filasQueLaBaseRechaza(): array
    {
        return [
            'tipo fuera de la lista' => [['tipo' => 'es judío']],
            'tipo vacío' => [['tipo' => '']],
            'actor vacío' => [['actor' => '']],
            'actor de solo espacios' => [['actor' => '   ']],
            'actor de 65 caracteres' => [['actor' => str_repeat('a', 65)]],
            'orden cero' => [['orden' => 0]],
            'orden negativo' => [['orden' => -1]],
            'solicitud que no existe' => [['exclusion' => 'no-existe']],
        ];
    }

    /** @param array<string, int|string> $cambios */
    #[DataProvider('filasQueLaBaseRechaza')]
    public function testLaBaseRechazaLoQueNoEsDeLaLista(array $cambios): void
    {
        foreach (self::drivers() as [$driver]) {
            $db = $this->conSolicitud($driver);
            try {
                $this->evento($db, (string)($cambios['exclusion'] ?? 's-1'), (int)($cambios['orden'] ?? 1), (string)($cambios['tipo'] ?? 'solicitada'), (string)($cambios['actor'] ?? 'a-1'));
                $this->fail("{$driver}: la base aceptó una fila que debía rechazar.");
            } catch (\PDOException) {
                $this->assertSame(0, (int)$db->fetchAll('SELECT COUNT(*) AS n FROM exclusion_evento')[0]['n'], $driver);
            }
        }
    }

    #[DataProvider('drivers')]
    public function testElMismoOrdenDosVecesEnUnaSolicitudSeRechazaPeroEnOtraSolicitudNo(string $driver): void
    {
        $db = $this->conSolicitud($driver);
        $db->execute(
            "INSERT INTO exclusion (id, persona_id, solicitante, motivo, estado, creada_en, cambiada_en)
             VALUES ('s-2', 1000000002, 'persona', 'otro', 'pendiente', ?, ?)",
            [self::HORA, self::HORA]
        );
        $this->evento($db, 's-1', 1);
        $this->evento($db, 's-2', 1); // otra solicitud: su orden empieza otra vez en 1

        $this->expectException(\PDOException::class);
        $this->evento($db, 's-1', 1);
    }

    #[DataProvider('drivers')]
    public function testUnaSolicitudConEventosNoSePuedeBorrarYElHistorialNoOcultaANadie(string $driver): void
    {
        $db = $this->conSolicitud($driver);
        $this->evento($db, 's-1', 1, 'verificada');

        // Un evento «verificada» no es una exclusión activa: la visibilidad la decide exclusion.estado, no el historial.
        $this->assertSame(0, (int)$db->fetchAll("SELECT COUNT(*) AS n FROM exclusion WHERE estado = 'activa'")[0]['n']);
        try {
            $db->execute("DELETE FROM exclusion WHERE id = 's-1'");
            $this->fail('Borrar una solicitud con historial debía fallar.');
        } catch (\PDOException) {
            $this->assertSame(1, (int)$db->fetchAll('SELECT COUNT(*) AS n FROM exclusion_evento')[0]['n']);
        }
    }
}

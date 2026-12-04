<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;
use PersonasEspeciales\Migrador;
use PHPUnit\Framework\TestCase;

/**
 * La migración 003 mueve datos que ya existen: la razón de cada rechazo, que estaba en `prueba`. Una prueba
 * con la base vacía no la ejercita; esta parte de una base con la forma anterior (migraciones 001 y 002).
 */
final class MigracionRazonTest extends TestCase
{
    use PostgresDePrueba;

    private PDO $pdo;
    private string $carpeta;

    protected function setUp(): void
    {
        $this->pdo = $this->conectar();
        $this->pdo->exec('DROP TABLE IF EXISTS exclusion_evento, exclusion, schema_migraciones CASCADE');
        $this->pdo->exec('DROP FUNCTION IF EXISTS exclusion_evento_solo_agrega() CASCADE');

        // Una carpeta con solo las dos primeras migraciones, copiadas de las reales: la base tal como estaba antes.
        $this->carpeta = sys_get_temp_dir() . '/pe-anterior-' . bin2hex(random_bytes(4));
        mkdir($this->carpeta);
        foreach (['001_exclusion.sql', '002_exclusion_evento.sql'] as $nombre) {
            copy(__DIR__ . '/../database/migraciones/' . $nombre, $this->carpeta . '/' . $nombre);
        }
        (new Migrador($this->pdo, $this->carpeta))->aplicar();
    }

    protected function tearDown(): void
    {
        if (isset($this->carpeta) && is_dir($this->carpeta)) {
            array_map('unlink', glob($this->carpeta . '/*') ?: []);
            rmdir($this->carpeta);
        }
    }

    private function insertarComoAntes(string $id, string $estado, ?string $prueba): void
    {
        $this->pdo->prepare(
            "INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, estado, creada_en, cambiada_en)
             VALUES (:id, :persona, 'persona', 'otro', :prueba, :estado, now(), now())"
        )->execute(['id' => $id, 'persona' => 'p-' . $id, 'prueba' => $prueba, 'estado' => $estado]);
    }

    public function testLaRazonDeLosRechazosYaGuardadosPasaASuColumna(): void
    {
        $this->insertarComoAntes('a', 'pendiente', null);
        $this->insertarComoAntes('b', 'activa', 'Cédula.');
        $this->insertarComoAntes('c', 'rechazada', 'La prueba no corresponde.');
        $this->insertarComoAntes('d', 'revocada', 'Acta de defunción.');

        $aplicadas = (new Migrador($this->pdo, __DIR__ . '/../database/migraciones'))->aplicar();

        self::assertSame(['003_razon_del_rechazo.sql'], $aplicadas, 'Solo aplica la nueva: las dos primeras no cambiaron.');
        $filas = $this->pdo->query('SELECT id, prueba, razon FROM exclusion ORDER BY id')?->fetchAll(PDO::FETCH_ASSOC);
        self::assertSame([
            ['id' => 'a', 'prueba' => null, 'razon' => null],
            ['id' => 'b', 'prueba' => 'Cédula.', 'razon' => null],
            ['id' => 'c', 'prueba' => null, 'razon' => 'La prueba no corresponde.'],
            ['id' => 'd', 'prueba' => 'Acta de defunción.', 'razon' => null],
        ], $filas);
    }

    public function testSiUnaFilaAnteriorEsIncoherenteLaMigracionFallaEnteraYNoDejaNadaAMedias(): void
    {
        // Algo que el código nunca escribió: una pendiente con «prueba».
        $this->insertarComoAntes('x', 'pendiente', 'una prueba que no debería estar');

        try {
            (new Migrador($this->pdo, __DIR__ . '/../database/migraciones'))->aplicar();
            self::fail('Debía fallar.');
        } catch (PDOException $e) {
            self::assertStringContainsString('exclusion_estado_coherente', $e->getMessage());
        }

        $columna = $this->pdo->query("SELECT count(*) FROM information_schema.columns WHERE table_name = 'exclusion' AND column_name = 'razon'")?->fetchColumn();
        self::assertSame(0, (int) $columna, 'La columna no debe quedar a medias.');
        $anotada = $this->pdo->query("SELECT count(*) FROM schema_migraciones WHERE nombre = '003_razon_del_rechazo.sql'")?->fetchColumn();
        self::assertSame(0, (int) $anotada);
    }
}

<?php

declare(strict_types=1);

namespace Tests;

use InvalidArgumentException;
use PDO;
use PDOException;
use PersonasEspeciales\Migrador;
use PHPUnit\Framework\TestCase;

/** Qué migraciones aplica el migrador, en qué orden y qué pasa si una falla. */
final class MigradorTest extends TestCase
{
    use ConMigracionesDePrueba;

    public function testLasMigracionesDelModuloYaEstanAplicadasYNoSeRepiten(): void
    {
        // conectar() ya las aplicó: correr otra vez no hace nada.
        $otraVez = (new Migrador($this->pdo, __DIR__ . '/../database/migraciones'))->aplicar();

        self::assertSame([], $otraVez);
        $nombres = $this->pdo->query('SELECT nombre FROM schema_migraciones ORDER BY nombre')?->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame(['001_exclusion.sql', '002_exclusion_evento.sql', '003_razon_del_rechazo.sql', '004_razon_cerrada_y_persona_numerica.sql', '005_una_solicitud_abierta.sql'], $nombres);
    }

    public function testAplicaSoloLasNuevasYEnOrden(): void
    {
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT)');
        $migrador = $this->migrador();
        self::assertSame(['001_a.sql'], $migrador->aplicar());

        $this->migracion('002_b.sql', 'CREATE TABLE pe_prueba_b (y INT)');

        self::assertSame(['002_b.sql'], $migrador->aplicar());
    }

    public function testUnaMigracionQueFallaNoDejaNadaAMedias(): void
    {
        // La primera sentencia sí corre; la segunda falla: no debe quedar ni la tabla ni la anotación.
        $this->migracion('001_a.sql', 'CREATE TABLE pe_prueba_a (x INT); SELECT * FROM no_existe;');

        try {
            $this->migrador()->aplicar();
            self::fail('Debía fallar.');
        } catch (PDOException) {
            // esperado
        }

        $tabla = $this->pdo->query("SELECT to_regclass('pe_prueba_a')")?->fetchColumn();
        self::assertNull($tabla);
        $anotadas = $this->pdo->query("SELECT count(*) FROM schema_migraciones WHERE nombre = '001_a.sql'")?->fetchColumn();
        self::assertSame(0, (int) $anotadas);
    }

    public function testNombreInvalidoEsUnError(): void
    {
        $this->migracion('1_mal.sql', 'SELECT 1');

        $this->expectException(InvalidArgumentException::class);
        $this->migrador()->aplicar();
    }
}

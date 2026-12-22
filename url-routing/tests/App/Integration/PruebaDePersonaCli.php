<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\TestCase;
use Tests\Support\ComandoDePrueba;

/** Lo común de las pruebas de bin/persona.php: una base SQLite migrada con una persona y su hijo, y el comando como subproceso. */
abstract class PruebaDePersonaCli extends TestCase
{
    use ComandoDePrueba;

    protected const ELLA = 6128479601;
    protected const HIJO = 6128479602;

    protected string $archivo;
    protected Database $db;

    protected function setUp(): void
    {
        $this->archivo = tempnam(sys_get_temp_dir(), 'persona_cli_') . '.sqlite';
        $this->db = new Database('sqlite:' . $this->archivo);
        (new Migrator($this->db, dirname(__DIR__, 3) . '/database/genealogy', 'genealogy'))->migrate();

        $this->db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Rosa Elena', 'Quintana Soto')", [self::ELLA]);
        $this->db->execute("INSERT INTO personas (id, nombres, apellidos, madre_id) VALUES (?, 'Hijo', 'Prueba', ?)", [self::HIJO, self::ELLA]);
        $this->db->execute("INSERT INTO sucesos (id, tipo, fecha, descripcion) VALUES (412979601, 'nacimiento', '1850-03-04', 'Hija de Rosa Elena Quintana')");
        $this->db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (412979601, ?, 'principal')", [self::ELLA]);
        $this->db->execute("INSERT INTO registros (id, titulo, tipo, fecha, fuente) VALUES (97960101, 'Acta de bautismo de Rosa Elena Quintana', 'acta', '1850-03-10', 'Parroquia')");
        $this->db->execute(
            "INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en) VALUES (7, 'persona', ?, 'me_nombra', 'Soy yo', 'ella@example.com', 'pendiente', ?)",
            [self::ELLA, date('Y-m-d H:i:s')]
        );
    }

    protected function tearDown(): void
    {
        foreach ([$this->archivo, $this->archivo . '-wal', $this->archivo . '-shm'] as $f) {
            @unlink($f);
        }
        @unlink(substr($this->archivo, 0, -7));
    }

    /** @return array{0: int, 1: string, 2: string} exit code, stdout, stderr */
    protected function correr(string ...$args): array
    {
        return $this->ejecutarComando('persona', $args, ['DB_DSN_GENEALOGY' => 'sqlite:' . $this->archivo]);
    }

    protected function existe(int $id): bool
    {
        return $this->db->fetchValue('SELECT 1 FROM personas WHERE id = ?', [$id]) !== null;
    }
}

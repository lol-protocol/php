<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas de las rectificaciones: una persona con sus eventos y otra aparte, en cada motor. */
abstract class PruebaDeRectificacionRepository extends TestCase
{
    protected const ELLA = 6128479601;
    protected const OTRA = 6128479604;
    protected const NACIMIENTO = 412979601;   // only hers
    protected const MATRIMONIO = 412979602;   // two principals

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    /** Ella (dead long ago, in the group García), her birth, a wedding with someone else and a pedido about each. */
    protected function mundo(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute("INSERT INTO grupos (id, apellido) VALUES (582317, 'García')");
        $db->execute("INSERT INTO personas (id, nombres, apellidos, sexo, grupo_id) VALUES (?, 'Rosa Elena', 'García Soto', 'F', 582317)", [self::ELLA]);
        $db->execute("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Otro', 'Esposo')", [self::OTRA]);
        $db->execute("INSERT INTO sucesos (id, tipo, fecha, descripcion) VALUES (?, 'nacimiento', '1850-03-04', 'Nació en casa')", [self::NACIMIENTO]);
        $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'matrimonio', '1870-06-01')", [self::MATRIMONIO]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::NACIMIENTO, self::ELLA]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::MATRIMONIO, self::ELLA]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::MATRIMONIO, self::OTRA]);
        $ahora = date('Y-m-d H:i:s');
        $db->execute("INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en) VALUES (1, 'persona', ?, 'me_nombra', 'x', 'a@example.com', 'pendiente', ?)", [self::ELLA, $ahora]);
        $db->execute("INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en) VALUES (2, 'persona', ?, 'otro', 'x', 'b@example.com', 'pendiente', ?)", [self::OTRA, $ahora]);

        return $db;
    }

    protected static function valor(Database $db, string $sql, array $params = []): mixed
    {
        return $db->fetchValue($sql, $params);
    }
}

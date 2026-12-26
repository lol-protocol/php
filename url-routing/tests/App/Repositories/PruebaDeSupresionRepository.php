<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\EntregaRepository;
use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\EnCadaMotor;
use Tests\Support\Siembra;
use Tests\Support\TestDatabases;

/** Lo común de las pruebas de la supresión: una persona con su hijo, su cónyuge y otra con pedido de retiro, en cada motor. */
abstract class PruebaDeSupresionRepository extends TestCase
{
    use EnCadaMotor;

    protected const ELLA = 6128479601;      // the persona who is erased
    protected const HIJO = 6128479602;      // her child
    protected const CONYUGE = 6128479603;   // her spouse
    protected const OTRA = 6128479604;      // someone else, with her own pedido de retiro

    protected const NACIMIENTO = 412979601;     // only hers
    protected const MATRIMONIO = 412979602;     // shared with her spouse
    protected const REGISTRO = 97960101;

    /**
     * Ella, with a child, a spouse and everything that can hang from a persona: an event of her own (with a record
     * about it), one shared with the spouse, a link, a colección, an organización, an id that redirects to her and
     * two pedidos de retiro (one about her, one about someone else).
     */
    protected function mundo(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->ejecutar("INSERT INTO usuarios (id, email, nombre) VALUES (1, 'u@example.com', 'U')");
        $db->ejecutar("INSERT INTO lugares (ruta, padre_ruta, codigo, nombre, nivel) VALUES ('mx', NULL, 'mx', 'México', 1)");
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, sexo) VALUES (?, 'Rosa Elena', 'Quintana Soto', 'F')", [self::ELLA]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos, padre_id, madre_id) VALUES (?, 'Hijo', 'Prueba', NULL, ?)", [self::HIJO, self::ELLA]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Cónyuge', 'Prueba')", [self::CONYUGE]);
        $db->ejecutar("INSERT INTO personas (id, nombres, apellidos) VALUES (?, 'Otra', 'Persona')", [self::OTRA]);

        $db->ejecutar("INSERT INTO sucesos (id, tipo, fecha, lugar_ruta, descripcion) VALUES (?, 'nacimiento', '1850-03-04', 'mx', 'Nació en casa')", [self::NACIMIENTO]);
        $db->ejecutar("INSERT INTO sucesos (id, tipo, fecha, lugar_ruta, descripcion) VALUES (?, 'matrimonio', '1870-06-01', 'mx', NULL)", [self::MATRIMONIO]);
        Siembra::participa($db, self::NACIMIENTO, self::ELLA);
        Siembra::participa($db, self::MATRIMONIO, self::ELLA);
        Siembra::participa($db, self::MATRIMONIO, self::CONYUGE);

        $db->ejecutar("INSERT INTO registros (id, titulo, tipo, fecha, fuente) VALUES (?, 'Acta de bautismo', 'acta', '1850-03-10', 'Parroquia')", [self::REGISTRO]);
        $db->ejecutar('INSERT INTO registro_sucesos (registro_id, suceso_id) VALUES (?, ?)', [self::REGISTRO, self::NACIMIENTO]);

        $db->ejecutar("INSERT INTO vinculos (persona_a, persona_b, tipo) VALUES (?, ?, 'conyuge')", [self::ELLA, self::CONYUGE]);
        $db->ejecutar("INSERT INTO colecciones (id, nombre, usuario_id, publica) VALUES (1000999, 'Familia', 1, TRUE)");
        $db->ejecutar('INSERT INTO coleccion_personas (coleccion_id, persona_id) VALUES (1000999, ?)', [self::ELLA]);
        $db->ejecutar("INSERT INTO organizaciones (id, nombre, tipo) VALUES (10999, 'Parroquia', 'parroquia')");
        $db->ejecutar("INSERT INTO organizacion_miembros (organizacion_id, persona_id, rol) VALUES (10999, ?, 'feligresa')", [self::ELLA]);
        $db->ejecutar('INSERT INTO persona_alias (id, persona_id) VALUES (6128479699, ?)', [self::ELLA]);

        $ahora = date('Y-m-d H:i:s');
        $db->ejecutar("INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en) VALUES (1, 'persona', ?, 'me_nombra', 'Soy yo', 'ella@example.com', 'oculto', ?)", [self::ELLA, $ahora]);
        $db->ejecutar("INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, estado, creado_en) VALUES (2, 'persona', ?, 'otro', 'Otra', 'otra@example.com', 'pendiente', ?)", [self::OTRA, $ahora]);

        // a delivery with a key for her and one for someone else
        $entregas = new EntregaRepository($db);
        $entregas->crear(self::ELLA);
        $entregas->crear(self::OTRA);

        return $db;
    }

    protected static function cuantas(Database $db, string $sql, array $params = []): int
    {
        return (int)$db->valor($sql, $params);
    }

    // --- acceso ----------------------------------------------------------------------
}

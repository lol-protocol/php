<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Clientes\ClienteRepository;

/** Migracion 023: cada rango de edad lleva la fecha en que se calculo. */
final class RangoDeEdadFechaTest extends IntegracionTestCase
{
    public function testUnClienteNuevoGuardaElRangoConLaFechaDeHoy(): void
    {
        $id = (new ClienteRepository())->crear([
            'nombre' => 'Fecha del rango', 'email' => 'rango-fecha-' . uniqid() . '@example.com', 'segmento' => 'general',
            'fecha_alta' => date('Y-m-d'), 'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol',
            'genero' => 'No especifica', 'fecha_nacimiento' => date('Y-m-d', strtotime('-30 years')),
        ]);

        $cliente = (new ClienteRepository())->porId($id);

        self::assertNotNull($cliente);
        self::assertSame(date('Y-m-d'), $cliente['rango_de_edad_al']);
        self::assertSame('25-34', $cliente['rango_de_edad']);
    }

    public function testUnInsertDirectoTomaLaFechaDeHoyPorDefecto(): void
    {
        $db = Database::connection();
        $db->exec(
            "INSERT INTO usuarios_funnel (nombre, email, canal, pais_codigo, ciudad, idioma, genero, rango_de_edad, fecha_visita)
             VALUES ('Directo', 'directo-fecha-" . uniqid() . "@example.com', 'ads', 'AR', 'X', 'Espanol', 'No especifica', '35-44', CURRENT_DATE)"
        );
        $id = (int) $db->lastInsertId('usuarios_funnel_id_seq');

        self::assertSame(date('Y-m-d'), $db->query("SELECT rango_de_edad_al FROM usuarios_funnel WHERE id = {$id}")->fetchColumn());
    }

    public function testLaFechaEsObligatoria(): void
    {
        $nulo = Database::connection()->query(
            "SELECT is_nullable FROM information_schema.columns WHERE table_name = 'clientes' AND column_name = 'rango_de_edad_al'"
        )->fetchColumn();

        self::assertSame('NO', $nulo);
    }
}

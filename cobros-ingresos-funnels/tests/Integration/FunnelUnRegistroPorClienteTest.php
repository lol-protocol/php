<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use PDOException;

/** La migracion 025: dos registros del funnel no pueden apuntar al mismo cliente (su cobro se contaria dos veces). */
final class FunnelUnRegistroPorClienteTest extends IntegracionTestCase
{
	public function testElMismoClienteNoPuedeTenerDosRegistrosEnElFunnel(): void
	{
		$this->expectException(PDOException::class);
		$this->expectExceptionMessage('usuarios_funnel_un_registro_por_cliente');

		// Copia un registro que ya apunta a un cliente, con otro id y otro email (los dos tambien son unicos).
		Database::connection()->exec(
			"INSERT INTO usuarios_funnel
			 SELECT (jsonb_populate_record(u, jsonb_build_object('id', 999999, 'email', 'repetido@ejemplo.test'))).*
			 FROM usuarios_funnel u WHERE cliente_id IS NOT NULL ORDER BY id LIMIT 1"
		);
	}
}

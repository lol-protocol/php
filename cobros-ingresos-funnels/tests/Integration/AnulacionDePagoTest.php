<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Operaciones\AnulacionDePago;
use App\Operaciones\EdicionDePago;
use PDO;
use PHPUnit\Framework\TestCase;

/** La auditoria de una anulacion dice el monto que el pago tenia al anularse, no el que habia al abrir la pantalla. Se deshace al final. */
final class AnulacionDePagoTest extends TestCase
{
	private PDO $db;

	protected function setUp(): void
	{
		$this->db = Database::connection();
		$this->db->beginTransaction();
	}

	protected function tearDown(): void
	{
		$this->db->rollBack();
	}

	public function testLaAuditoriaDiceElMontoDelMomentoDeAnular(): void
	{
		$pago = $this->db->query(
			'SELECT p.id, p.fecha_pago, p.metodo, p.moneda_codigo FROM pagos p JOIN boletas b ON b.id = p.boleta_id
			 WHERE NOT p.anulada AND NOT b.anulada AND p.monto > 100 ORDER BY p.id LIMIT 1'
		)->fetch();
		self::assertIsArray($pago, 'los datos de ejemplo traen un pago asi');

		// Otra persona corrige el pago mientras la pantalla de anular esta abierta.
		self::assertNull(EdicionDePago::editar($pago['id'], 50.0, $pago['fecha_pago'], $pago['metodo']));
		self::assertFalse(AnulacionDePago::anular($pago['id']));

		self::assertSame(
			sprintf('Pago #%d (%s)', $pago['id'], dinero_en_moneda(50.0, $pago['moneda_codigo'])),
			$this->db->query("SELECT detalle FROM auditoria WHERE entidad = 'pago' AND accion = 'anular' AND entidad_id = {$pago['id']}")->fetchColumn()
		);
	}

	public function testUnPagoQueNoExisteNoSeAnulaNiSeAudita(): void
	{
		$antes = $this->db->query('SELECT COUNT(*) FROM auditoria')->fetchColumn();

		self::assertFalse(AnulacionDePago::anular(2147483647));
		self::assertSame($antes, $this->db->query('SELECT COUNT(*) FROM auditoria')->fetchColumn());
	}
}

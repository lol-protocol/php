<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Operaciones\DevolucionDeNota;
use App\Repositories\Clientes\AnonimizacionRepository;
use App\Repositories\Notas\NotaCreditoRepository;

/** Registrar la devolucion de una nota, sin pasar por la pantalla (el flujo por HTTP esta en DevolucionDeNotasTest). */
final class DevolucionDeNotaTest extends IntegracionTestCase
{
    private const HOY = '2026-03-20';

    /** @return array{id: int, cliente_id: int, cliente: string} una nota emitida el 2026-03-01 */
    private function nota(): array
    {
        $boleta = Database::connection()->query(
            'SELECT b.id, b.cliente_id, b.moneda_codigo, c.nombre FROM boletas b JOIN clientes c ON c.id = b.cliente_id
             WHERE c.anonimizado_en IS NULL ORDER BY b.id LIMIT 1'
        )->fetch();
        self::assertNotFalse($boleta, 'este test asume que el seed dejo al menos una boleta');
        $id = (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta['id'], 'cliente_id' => $boleta['cliente_id'], 'monto' => 50.0,
            'moneda_codigo' => $boleta['moneda_codigo'], 'fecha' => '2026-03-01', 'motivo' => 'Prueba',
        ]);

        return ['id' => $id, 'cliente_id' => (int) $boleta['cliente_id'], 'cliente' => (string) $boleta['nombre']];
    }

    /** @return list<string> */
    private static function auditoria(int $id): array
    {
        $stmt = Database::connection()->prepare("SELECT detalle FROM auditoria WHERE entidad = 'nota_credito' AND accion = 'devolver' AND entidad_id = :id");
        $stmt->execute([':id' => $id]);

        return array_values(array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN)));
    }

    public function testRegistraLaFechaYLaAuditaUnaSolaVez(): void
    {
        $nota = $this->nota();

        self::assertNull(DevolucionDeNota::registrar($nota['id'], '2026-03-10', self::HOY));
        self::assertNull(DevolucionDeNota::registrar($nota['id'], 'cualquier cosa', self::HOY), 'ya devuelta: no se valida ni se registra otra vez');

        self::assertSame('2026-03-10', (new NotaCreditoRepository())->porId($nota['id'])['fecha_devolucion'] ?? null);
        $entradas = self::auditoria($nota['id']);
        self::assertCount(1, $entradas);
        self::assertStringContainsString("devueltos a {$nota['cliente']} el 2026-03-10", $entradas[0]);
    }

    public function testUnaFechaMalaDevuelveSuMensajeYNoRegistraNada(): void
    {
        $nota = $this->nota();

        self::assertSame('La fecha de devolución no puede ser futura.', DevolucionDeNota::registrar($nota['id'], '2026-03-21', self::HOY));
        self::assertSame([], self::auditoria($nota['id']));
        self::assertNull((new NotaCreditoRepository())->porId($nota['id'])['fecha_devolucion'] ?? null);
    }

    public function testUnaNotaQueNoExisteLoDice(): void
    {
        self::assertSame('La nota de crédito ya no existe.', DevolucionDeNota::registrar(2147483647, '2026-03-10', self::HOY));
    }

    public function testLaAuditoriaDeUnClienteAnonimizadoNoLlevaSuNombre(): void
    {
        $nota = $this->nota();
        (new AnonimizacionRepository())->anonimizarYAuditar($nota['cliente_id'], 'prueba');

        self::assertNull(DevolucionDeNota::registrar($nota['id'], '2026-03-10', self::HOY));
        self::assertStringNotContainsString($nota['cliente'], implode("\n", self::auditoria($nota['id'])));
    }
}

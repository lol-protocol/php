<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Notas\NotaCreditoRepository;
use App\Repositories\Pagos\PagoRepository;
use App\Tasas\ActualizadorDeTasas;
use App\Tasas\RespuestaDeTasas;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Lo que comparten las pruebas del actualizador de tasas: la hora fija, una fuente de ejemplo que trae todo el catálogo y los ayudantes para leer monedas y movimientos.
 */
abstract class ActualizadorDeTasasTestCase extends IntegracionTestCase
{
    protected DateTimeImmutable $ahora;

    protected function setUp(): void
    {
        parent::setUp();
        Database::connection()->exec('UPDATE monedas SET tasa_actualizada_en = NULL, tasa_fuente = NULL');
        $this->ahora = new DateTimeImmutable('2026-10-07 12:00:00', new DateTimeZone('UTC'));
    }

    /** @return list<string> las monedas del catalogo, menos USD */
    protected function catalogo(): array
    {
        /** @var list<string> */
        return Database::connection()->query("SELECT codigo FROM monedas WHERE codigo <> 'USD' ORDER BY codigo")->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Una fuente que trae todas las monedas del catalogo a 2 unidades por USD
     * (1 unidad = 0.5 USD), salvo lo que se pida: un valor cambia la tasa de esa
     * moneda y null la saca de la respuesta.
     *
     * @param array<string, mixed> $cambios codigo => unidades por USD
     * @param array<string, mixed> $extra campos de nivel superior de la respuesta
     */
    protected function fuente(array $cambios = [], array $extra = []): RespuestaDeTasas
    {
        $rates = ['USD' => 1];
        foreach ($this->catalogo() as $codigo) {
            $rates[$codigo] = 2;
        }
        foreach ($cambios as $codigo => $valor) {
            if ($valor === null) {
                unset($rates[$codigo]);
            } else {
                $rates[$codigo] = $valor;
            }
        }

        return RespuestaDeTasas::desdeJson((string) json_encode(['base_code' => 'USD', 'rates' => $rates] + $extra));
    }

    /**
     * Pasa a la base las tasas de $respuesta, como 'fuente-de-prueba' y a la hora fija del test salvo que se pida otra.
     *
     * @return array<string, mixed> el informe de ActualizadorDeTasas::aplicar()
     */
    protected function actualizar(RespuestaDeTasas $respuesta, bool $simular = false, bool $forzar = false, ?DateTimeImmutable $ahora = null): array
    {
        return (new ActualizadorDeTasas())->aplicar($respuesta, 'fuente-de-prueba', $simular, $forzar, $ahora ?? $this->ahora);
    }

    /** @return array{tasa_a_usd: string, actualizada: ?string, tasa_fuente: ?string} */
    protected function moneda(string $codigo): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT tasa_a_usd, to_char(tasa_actualizada_en AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI:SS') AS actualizada, tasa_fuente
             FROM monedas WHERE codigo = :codigo"
        );
        $stmt->execute([':codigo' => $codigo]);

        /** @var array{tasa_a_usd: string, actualizada: ?string, tasa_fuente: ?string} */
        return $stmt->fetch();
    }

    protected function conFechaEnLaBase(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM monedas WHERE tasa_actualizada_en IS NOT NULL')->fetchColumn();
    }

    // ---- Las filas que se grabaron con la tasa de ejemplo (migracion 011) ----

    /** Una moneda del catalogo sin ninguna boleta, pago ni nota de credito en la base: lo que cargue el test es todo lo que hay. */
    protected function monedaSinMovimientos(): string
    {
        $moneda = Database::connection()->query(
            "SELECT m.codigo FROM monedas m
             WHERE m.codigo <> 'USD'
               AND NOT EXISTS (SELECT 1 FROM boletas b WHERE b.moneda_codigo = m.codigo)
               AND NOT EXISTS (SELECT 1 FROM pagos p WHERE p.moneda_codigo = m.codigo)
               AND NOT EXISTS (SELECT 1 FROM notas_credito n WHERE n.moneda_codigo = m.codigo)
             ORDER BY m.codigo LIMIT 1"
        )->fetchColumn();
        self::assertIsString($moneda);

        return $moneda;
    }

    /**
     * Una boleta, un pago y una nota de credito en $moneda, grabados con la tasa que
     * tiene ahora (la de ejemplo). Devuelve los ids.
     *
     * @return array{boleta: int, pago: int, nota: int}
     */
    protected function movimientosEn(string $moneda): array
    {
        $cliente = (new ClienteRepository())->crear([
            'nombre' => 'Cliente de las tasas', 'email' => 'tasas-' . uniqid('', true) . '@example.com', 'segmento' => 'general',
            'fecha_alta' => '2091-02-01', 'pais_codigo' => 'AR', 'ciudad' => 'Rosario', 'idioma' => 'Espanol',
            'genero' => 'No especifica', 'fecha_nacimiento' => '1990-05-05',
        ]);
        $boleta = (new BoletaRepository())->crear([
            'cliente_id' => $cliente, 'concepto' => 'x', 'monto' => '1000.00', 'moneda_codigo' => $moneda,
            'fecha_emision' => '2090-03-15', 'fecha_vencimiento' => '2090-04-15',
        ]);
        $pago = (new PagoRepository())->crear([
            'boleta_id' => $boleta, 'cliente_id' => $cliente, 'monto' => '400.00', 'moneda_codigo' => $moneda,
            'fecha_pago' => '2090-03-20', 'metodo' => 'transferencia',
        ]);
        $nota = (new NotaCreditoRepository())->crear([
            'boleta_id' => $boleta, 'cliente_id' => $cliente, 'monto' => '400.00', 'moneda_codigo' => $moneda,
            'fecha' => '2090-03-25', 'motivo' => 'x',
        ]);
        self::assertSame($this->moneda($moneda)['tasa_a_usd'], $this->tasaDe('boletas', $boleta, 8), 'grabadas con la tasa de ejemplo');

        return ['boleta' => $boleta, 'pago' => $pago, 'nota' => $nota];
    }

    protected function tasaDe(string $tabla, int $id, int $decimales = 8): string
    {
        $stmt = Database::connection()->prepare("SELECT round(tasa_a_usd, {$decimales}) FROM {$tabla} WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return (string) $stmt->fetchColumn();
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;
use PHPUnit\Framework\TestCase;

/**
 * La primera carga de tasas (bin/actualizar_tasas.php, en otro proceso) mientras se registra un pago: esta conexion tiene
 * tomada la boleta, como RegistroDePago, y guarda el pago recien cuando la carga ya esta esperando. No puede usar la
 * transaccion de IntegracionTestCase (el otro proceso no veria nada), asi que guarda las tasas y las devuelve al terminar.
 */
final class CargaDeTasasConPagoEnCursoTest extends TestCase
{
    private const TABLAS = ['boletas', 'pagos', 'notas_credito'];

    private string $archivo = '';
    private int $boletaId = 0;

    protected function setUp(): void
    {
        $db = Database::connection();
        $db->exec('CREATE TEMP TABLE antes_monedas AS SELECT codigo, tasa_a_usd, tasa_actualizada_en, tasa_fuente FROM monedas');
        foreach (self::TABLAS as $tabla) {
            $db->exec("CREATE TEMP TABLE antes_{$tabla} AS SELECT id, tasa_a_usd FROM {$tabla}");
        }
        $db->exec('CREATE TEMP TABLE antes_maximos AS SELECT (SELECT COALESCE(MAX(id), 0) FROM historial_de_tasas) AS historial,
                   (SELECT COALESCE(MAX(id), 0) FROM auditoria) AS auditoria');
        $db->exec('UPDATE monedas SET tasa_actualizada_en = NULL, tasa_fuente = NULL');
    }

    protected function tearDown(): void
    {
        $db = Database::connection();
        $db->exec("DELETE FROM pagos WHERE boleta_id = {$this->boletaId}");
        $db->exec("DELETE FROM boletas WHERE id = {$this->boletaId}");
        $db->exec('UPDATE monedas m SET tasa_a_usd = a.tasa_a_usd, tasa_actualizada_en = a.tasa_actualizada_en, tasa_fuente = a.tasa_fuente
                   FROM antes_monedas a WHERE a.codigo = m.codigo');
        foreach (self::TABLAS as $tabla) {
            $db->exec("UPDATE {$tabla} x SET tasa_a_usd = a.tasa_a_usd FROM antes_{$tabla} a WHERE a.id = x.id");
            $db->exec("DROP TABLE antes_{$tabla}");
        }
        $db->exec('DELETE FROM historial_de_tasas WHERE id > (SELECT historial FROM antes_maximos)');
        $db->exec('DELETE FROM auditoria WHERE id > (SELECT auditoria FROM antes_maximos)');
        $db->exec('DROP TABLE antes_monedas, antes_maximos');
        if ($this->archivo !== '') {
            unlink($this->archivo);
        }
    }

    public function testNiLaCargaNiElPagoSeAbortanYElPagoQuedaConLaTasaReal(): void
    {
        $db = Database::connection();
        $clienteId = (int) $db->query('SELECT MIN(id) FROM clientes WHERE anonimizado_en IS NULL')->fetchColumn();
        $this->boletaId = (new BoletaRepository())->crear([
            'cliente_id' => $clienteId, 'concepto' => 'Pago en curso', 'monto' => 100.0, 'moneda_codigo' => 'CLP',
            'fecha_emision' => date('Y-m-d'), 'fecha_vencimiento' => date('Y-m-d'),
        ]);
        $rates = $db->query("SELECT json_object_agg(codigo, round(1.1 / tasa_a_usd, 6)) FROM monedas WHERE codigo <> 'USD'")->fetchColumn();
        $this->archivo = (string) tempnam(sys_get_temp_dir(), 'tasas');
        file_put_contents($this->archivo, '{"base":"USD","time_last_update_unix":' . time() . ',"rates":' . $rates . '}');

        $db->beginTransaction();
        (new BoletaRepository())->bloquear($this->boletaId);
        $carga = proc_open(
            [PHP_BINARY, dirname(__DIR__, 2) . '/bin/actualizar_tasas.php', '--archivo=' . $this->archivo],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tubos
        );
        self::assertIsResource($carga);
        sleep(2);   // la carga ya esta esperando la fila de la boleta
        $db->prepare(
            "INSERT INTO pagos (boleta_id, cliente_id, monto, moneda_codigo, fecha_pago, metodo)
             VALUES (:boleta, :cliente, 1, 'CLP', CURRENT_DATE, 'tarjeta')"
        )->execute([':boleta' => $this->boletaId, ':cliente' => $clienteId]);
        $db->commit();

        $errores = (string) stream_get_contents($tubos[2]);
        stream_get_contents($tubos[1]);
        self::assertSame(0, proc_close($carga), $errores);
        $distintas = $db->query(
            "SELECT COUNT(*) FROM pagos p JOIN monedas m ON m.codigo = p.moneda_codigo
             WHERE p.boleta_id = {$this->boletaId} AND p.tasa_a_usd <> m.tasa_a_usd"
        )->fetchColumn();
        self::assertSame(0, (int) $distintas, 'el pago que se estaba guardando quedo con la tasa real');
    }
}

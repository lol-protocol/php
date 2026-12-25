<?php

declare(strict_types=1);

namespace App\Tests\Http;

use App\Nucleo\Database;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Clientes\ClienteRepository;
use App\Repositories\Pagos\PagoRepository;

/**
 * Lo que comparten las pruebas de escritura por HTTP: el cliente 1 del seed y las boletas y pagos de prueba, que se borran al terminar.
 */
abstract class AltasTestCase extends HttpTestCase
{
    use BorradoDeAltas;
    use FormulariosDeAlta;

    protected const CLIENTE = 1;
    protected const BOLETA_NUEVA = 'page=boleta-nueva';
    protected const PAGO_NUEVO = 'page=pago-nuevo&cliente_id=' . self::CLIENTE;
    protected const CLIENTE_NUEVO = 'page=cliente-nuevo';

    /** Una boleta de prueba del cliente 1, commiteada, que se borra (con todo lo que se le cuelgue) al final. */
    protected function boletaDePrueba(): int
    {
        $cliente = (new ClienteRepository())->porId(self::CLIENTE);
        self::assertNotNull($cliente, 'estos tests asumen que el cliente #1 existe (lo trae el seed)');

        $id = (new BoletaRepository())->crear([
            'cliente_id' => self::CLIENTE,
            'concepto' => 'Boleta de prueba HTTP ' . uniqid(),
            'monto' => 1000,
            'moneda_codigo' => $cliente['moneda_codigo'],
            'fecha_emision' => '2020-01-01',
            'fecha_vencimiento' => '2020-02-01',
        ]);
        $this->alTerminar(static fn () => self::borrarBoletaConTodo($id));

        return $id;
    }

    protected function pagoDePrueba(int $boletaId): int
    {
        $boleta = (new BoletaRepository())->porId($boletaId);
        self::assertNotNull($boleta);

        return (new PagoRepository())->crear([
            'boleta_id' => $boletaId,
            'cliente_id' => self::CLIENTE,
            'monto' => 100,
            'moneda_codigo' => $boleta['moneda_codigo'],
            'fecha_pago' => '2020-01-15',
            'metodo' => 'tarjeta',
        ]);
    }

    protected static function montoDelPago(int $id): float
    {
        $pago = (new PagoRepository())->porId($id);
        self::assertNotNull($pago);

        return (float) $pago['monto'];
    }

    protected static function montoDeLaBoleta(int $id): float
    {
        $boleta = (new BoletaRepository())->porId($id);
        self::assertNotNull($boleta);

        return (float) $boleta['monto'];
    }

    protected static function pagosDe(int $boletaId): int
    {
        return self::contar('SELECT COUNT(*) FROM pagos WHERE boleta_id = :id', [':id' => $boletaId]);
    }

    protected static function boletasCon(string $concepto): int
    {
        return self::contar('SELECT COUNT(*) FROM boletas WHERE concepto = :c', [':c' => $concepto]);
    }

    protected static function clientesCon(string $email): int
    {
        return self::contar('SELECT COUNT(*) FROM clientes WHERE email = :e', [':e' => $email]);
    }

    protected static function contar(string $sql, array $parametros): int
    {
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($parametros);

        return (int) $stmt->fetchColumn();
    }
}

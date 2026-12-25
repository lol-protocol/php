<?php

declare(strict_types=1);

namespace App\Desarrollo;

use DateTimeImmutable;
use PDO;

/** Las boletas de los datos de ejemplo, sus pagos y unos anticipos sueltos, cada uno en la moneda del pais del cliente. */
final class CobrosDeEjemplo
{
    private const ANTICIPOS = 10;

    /** @var list<int> */
    private array $boletas = [];
    /** @var array<int, int|null> id del pago => id de su boleta (null: anticipo) */
    private array $boletaDelPago = [];
    /** @var array<string, int> los montos de una moneda sin decimales (yen, won) son enteros (migracion 014) */
    private array $decimalesPorMoneda;

    /** @param array<string, mixed> $datos lo que trae datos/estaticos/datos-de-ejemplo.php */
    public function __construct(PDO $db, private readonly FilasDeEjemplo $filas, private readonly array $datos, private readonly DateTimeImmutable $hoy)
    {
        $this->decimalesPorMoneda = array_map('intval', $db->query('SELECT codigo, decimales FROM monedas')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    /**
     * @param list<array{id: int, fecha_alta: string, moneda: string}> $clientes
     * @return array{boletas: list<int>, boletaDelPago: array<int, int|null>}
     */
    public function generar(array $clientes): array
    {
        foreach ($clientes as $cliente) {
            $alta = new DateTimeImmutable($cliente['fecha_alta']);
            if ($alta < $this->hoy) {
                $this->boletasDe($cliente, $alta);
            }
        }
        for ($i = 0; $i < self::ANTICIPOS; $i++) {
            $this->anticipoDe($clientes[array_rand($clientes)]);
        }

        return ['boletas' => $this->boletas, 'boletaDelPago' => $this->boletaDelPago];
    }

    /** @param array{id: int, fecha_alta: string, moneda: string} $cliente */
    private function boletasDe(array $cliente, DateTimeImmutable $alta): void
    {
        $cuantas = mt_rand(1, 6);
        $cursor = $alta;
        for ($i = 0; $i < $cuantas && $cursor < $this->hoy; $i++) {
            $emision = Azar::diasAleatorios($cursor, 25);
            if ($emision >= $this->hoy) {
                break;
            }
            $this->boletaConSuPago($cliente, $emision);
            $cursor = $emision->modify('+' . mt_rand(20, 45) . ' days');
        }
    }

    /** @param array{id: int, fecha_alta: string, moneda: string} $cliente */
    private function boletaConSuPago(array $cliente, DateTimeImmutable $emision): void
    {
        $vencimiento = $emision->modify('+30 days');
        $monto = $this->monto(mt_rand(15000, 320000) / 100, $cliente);
        $conceptos = $this->datos['conceptos'];
        $boletaId = $this->filas->insertar('boletas', [
            'cliente_id' => $cliente['id'],
            'concepto' => $conceptos[array_rand($conceptos)],
            'monto' => $monto,
            'moneda_codigo' => $cliente['moneda'],
            'fecha_emision' => Formato::fecha($emision),
            'fecha_vencimiento' => Formato::fecha($vencimiento),
        ]);
        $this->boletas[] = $boletaId;

        $comportamiento = Azar::eleccionPonderada(['pagada' => 70, 'parcial' => 15, 'pendiente' => 15]);
        if ($comportamiento === 'pendiente') {
            return;
        }
        $pagado = $comportamiento === 'pagada' ? $monto : $this->monto($monto * (mt_rand(30, 70) / 100), $cliente);
        $limite = min($this->hoy, $vencimiento->modify('+20 days'));
        $fecha = Azar::diasAleatorios($emision, max(1, Formato::diasEntre($emision, $limite)));
        if ($fecha <= $this->hoy) {
            $this->pago($cliente, $boletaId, $pagado, $fecha);
        }
    }

    /**
     * Desde 90 dias atras, pero nunca antes de que el cliente exista.
     *
     * @param array{id: int, fecha_alta: string, moneda: string} $cliente
     */
    private function anticipoDe(array $cliente): void
    {
        $desde = max($this->hoy->modify('-90 days'), new DateTimeImmutable($cliente['fecha_alta']));
        $fecha = Azar::diasAleatorios($desde, (int) $desde->diff($this->hoy)->days);
        $this->pago($cliente, null, $this->monto(mt_rand(5000, 60000) / 100, $cliente), $fecha);
    }

    /** @param array{id: int, fecha_alta: string, moneda: string} $cliente */
    private function pago(array $cliente, ?int $boletaId, float $monto, DateTimeImmutable $fecha): void
    {
        $id = $this->filas->insertar('pagos', [
            'boleta_id' => $boletaId,
            'cliente_id' => $cliente['id'],
            'monto' => $monto,
            'moneda_codigo' => $cliente['moneda'],
            'fecha_pago' => Formato::fecha($fecha),
            'metodo' => Azar::eleccionPonderada($this->datos['metodoPesos']),
        ]);
        $this->boletaDelPago[$id] = $boletaId;
    }

    /** @param array{id: int, fecha_alta: string, moneda: string} $cliente */
    private function monto(float $monto, array $cliente): float
    {
        return Formato::enLaMoneda($monto, $cliente['moneda'], $this->decimalesPorMoneda);
    }
}

<?php

declare(strict_types=1);

namespace App\Desarrollo;

use App\Dominio\Dinero;
use DateTimeImmutable;
use PDO;

/**
 * Anula un par de boletas y de pagos de ejemplo, para ver la insignia «Anulada» y probar el filtro sin anular nada a mano. Si la
 * boleta ya tenia pagos se emite su nota de credito, igual que en la app: los pagos siguen en el historial y la nota los netea.
 */
final class AnulacionesDeEjemplo
{
    public function __construct(private readonly PDO $db, private readonly FilasDeEjemplo $filas, private readonly DateTimeImmutable $hoy)
    {
    }

    /**
     * @param list<int> $boletas
     * @param array<int, int|null> $boletaDelPago id del pago => id de su boleta (null: anticipo)
     */
    public function generar(array $boletas, array $boletaDelPago): void
    {
        $aAnular = array_slice($boletas, 4, 2);
        foreach ($aAnular as $id) {
            $this->anularBoleta($id);
        }

        // Los pagos de una boleta anulada quedan congelados y su devolucion ya la cubre la nota: anularlos tambien los
        // descontaria dos veces. Por eso solo se anulan los de boletas vigentes y los anticipos.
        $anulables = array_keys(array_filter($boletaDelPago, static fn (?int $boleta): bool => !in_array($boleta, $aAnular, true)));
        $anular = $this->db->prepare('UPDATE pagos SET anulada = TRUE WHERE id = :id');
        foreach (array_slice($anulables, 4, 2) as $id) {
            $anular->execute([':id' => $id]);
        }
    }

    private function anularBoleta(int $id): void
    {
        $consulta = $this->db->prepare(
            'SELECT b.cliente_id, b.concepto, b.moneda_codigo,
                    COALESCE((SELECT SUM(p.monto) FROM pagos p WHERE p.boleta_id = b.id AND NOT p.anulada), 0) AS pagado
             FROM boletas b WHERE b.id = :id'
        );
        $consulta->execute([':id' => $id]);
        $boleta = $consulta->fetch();
        $this->db->prepare('UPDATE boletas SET anulada = TRUE WHERE id = :id')->execute([':id' => $id]);
        if (Dinero::cuentaComoCero((float) $boleta['pagado'])) {
            return;
        }

        $this->filas->insertar('notas_credito', [
            'boleta_id' => $id,
            'cliente_id' => $boleta['cliente_id'],
            'monto' => $boleta['pagado'],
            'moneda_codigo' => $boleta['moneda_codigo'],
            'fecha' => Formato::fecha($this->hoy),
            'motivo' => sprintf('Anulación de la boleta #%d ("%s")', $id, $boleta['concepto']),
        ]);
    }
}

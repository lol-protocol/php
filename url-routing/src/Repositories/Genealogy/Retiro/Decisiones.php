<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Retiro;

use App\Support\Datos\Database;
use App\Support\Nucleo\Tiempo;

/**
 * Opening a pedido and the owner deciding it; every change is appended to pedido_retiro_eventos.
 *
 * Part of App\Repositories\Genealogy\RetiroRepository (its constants and $this->db): it only holds the methods.
 */
trait Decisiones
{
    /**
     * Stores a new pedido ('pendiente', with its 'recibido' event) and returns its number. $marcas is what the
     * filter found in $detalle (see Support/Dominio/FiltroPedidos.php), for whoever reviews it.
     *
     * The number is MAX(id) + 1, and two people asking at the same moment read the same maximum: the second
     * INSERT then breaks the primary key. That person must not get an error page, because the complaint would
     * be lost, so the whole transaction is tried again and reads the maximum the winner left. Only that error is
     * retried (a CHECK that refuses the data, or a database that is down, would fail the same way every time).
     */
    public function crear(string $tipo, int $id, string $motivo, string $detalle, string $contacto, ?string $marcas = null, ?int $ahora = null): int
    {
        $cuando = Tiempo::marca($ahora);

        return $this->db->transaccionConReintento(function () use ($tipo, $id, $motivo, $detalle, $contacto, $marcas, $cuando): int {
            $numero = $this->db->siguienteNumero('pedidos_retiro', 'id');
            $this->db->execute(
                'INSERT INTO pedidos_retiro (id, tipo, recurso_id, motivo, detalle, contacto, creado_en, marcas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$numero, $tipo, $id, $motivo, $detalle, $contacto, $cuando, $marcas]
            );
            $this->evento($numero, 'recibido', null, $cuando);

            return $numero;
        }, Database::INTENTOS_DE_NUMERO);
    }

    /** The owner's decision ($decision a DECISIONES key) on pedido $numero; false when there is no such pedido. */
    public function decidir(int $numero, string $decision, ?string $nota): bool
    {
        return $this->cambiarEstado($numero, self::DECISIONES[$decision], $nota, time());
    }

    /**
     * Moves pedido $numero to $estado and appends the event, together: a state with no event would leave the record
     * without the line that explains it. With $solo the pedido must still be in that state (the cron's hiding must
     * not override what the owner decided meanwhile). False when no pedido changed.
     */
    private function cambiarEstado(int $numero, string $estado, ?string $nota, int $ahora, ?string $solo = null): bool
    {
        return $this->db->transaction(function () use ($numero, $estado, $nota, $ahora, $solo): bool {
            $cambiados = $solo === null
                ? $this->db->execute('UPDATE pedidos_retiro SET estado = ? WHERE id = ?', [$estado, $numero])
                : $this->db->execute('UPDATE pedidos_retiro SET estado = ? WHERE id = ? AND estado = ?', [$estado, $numero, $solo]);
            if ($cambiados !== 1) {
                return false;
            }
            $this->evento($numero, $estado, $nota, Tiempo::marca($ahora));

            return true;
        });
    }

    private function evento(int $numero, string $estado, ?string $nota, string $cuando): void
    {
        $orden = $this->db->siguienteNumero('pedido_retiro_eventos', 'orden', ['pedido_id' => $numero]);
        $this->db->execute(
            'INSERT INTO pedido_retiro_eventos (pedido_id, orden, ocurrido_en, estado, nota) VALUES (?, ?, ?, ?, ?)',
            [$numero, $orden, $cuando, $estado, $nota]
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Repositories\Consultas;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Nucleo\Database;
use PDOException;

/**
 * Anonimizar a un cliente (migracion 022): se sobrescriben su nombre, email y ciudad, y el nombre y el email de su usuario del funnel;
 * quedan sus boletas, pagos y notas, asi que las cifras no cambian. Los originales se guardan aparte PLAZO_DIAS dias y en ese plazo se
 * puede deshacer; despues purgarVencidos() (bin/purgar_anonimizados.php) los borra y ya no hay vuelta atras.
 *
 * Todo lo que escribe va dentro de una transaccion (la de quien llama, o la propia con Database::transaccion()).
 */
final class AnonimizacionRepository
{
    use Consultas;

    /** Cuantos dias se puede deshacer. */
    public const PLAZO_DIAS = 7;

    /** Lo que dice el email de un cliente anonimizado: unico por id, y con un dominio que no puede existir (RFC 2606). */
    public static function emailAnonimo(int $clienteId): string
    {
        return "anonimizado-{$clienteId}@anonimizado.invalid";
    }

    public static function nombreAnonimo(int $clienteId): string
    {
        return "Cliente anonimizado #{$clienteId}";
    }

    public const CIUDAD_ANONIMA = '(anonimizada)';

    /**
     * Anonimiza al cliente. false si no existe o ya estaba anonimizado (anonimizar dos veces no pisa los originales guardados).
     * El estado lo decide la propia sentencia con la fila bloqueada, no una lectura de antes: dos pedidos a la vez anonimizan una sola vez.
     */
    public function anonimizar(int $id): bool
    {
        return Database::transaccion(function () use ($id): bool {
            $original = $this->fila('SELECT nombre, email, ciudad FROM clientes WHERE id = :id AND anonimizado_en IS NULL FOR UPDATE', [':id' => $id]);
            if ($original === null) {
                return false;
            }

            $alta = $this->fila(
                "SELECT id, detalle FROM auditoria WHERE entidad = 'cliente' AND entidad_id = :id AND accion = 'crear' ORDER BY id LIMIT 1",
                [':id' => $id]
            );

            $this->ejecutar(
                "INSERT INTO datos_anonimizados (cliente_id, nombre, email, ciudad, auditoria_id, auditoria_detalle, vence_en)
                 VALUES (:id, :nombre, :email, :ciudad, :aud_id, :aud_detalle, now() + make_interval(days => :dias))",
                [
                    ':id' => $id, ':nombre' => $original['nombre'], ':email' => $original['email'], ':ciudad' => $original['ciudad'],
                    ':aud_id' => $alta['id'] ?? null, ':aud_detalle' => $alta['detalle'] ?? null,
                    ':dias' => self::PLAZO_DIAS,
                ]
            );

            $this->ejecutar(
                'INSERT INTO datos_anonimizados_funnel (usuario_id, cliente_id, nombre, email)
                 SELECT id, cliente_id, nombre, email FROM usuarios_funnel WHERE cliente_id = :id',
                [':id' => $id]
            );
            $this->ejecutar(
                "UPDATE usuarios_funnel SET nombre = 'Usuario anonimizado #' || id,
                                            email = 'anonimizado-funnel-' || id || '@anonimizado.invalid', anonimizado_en = now()
                 WHERE cliente_id = :id",
                [':id' => $id]
            );

            if ($alta !== null) {
                $this->ejecutar('UPDATE auditoria SET detalle = :detalle WHERE id = :aud', [
                    ':detalle' => "Cliente #{$id} (datos personales anonimizados)", ':aud' => $alta['id'],
                ]);
            }

            (new AuditoriaAnonimizada())->ocultarNombre($id, (string) $original['nombre']);

            $this->ejecutar(
                'UPDATE clientes SET nombre = :nombre, email = :email, ciudad = :ciudad, anonimizado_en = now() WHERE id = :id',
                [':nombre' => self::nombreAnonimo($id), ':email' => self::emailAnonimo($id), ':ciudad' => self::CIUDAD_ANONIMA, ':id' => $id]
            );

            return true;
        });
    }

    /**
     * Anonimiza al cliente y deja la entrada de auditoria, en la misma transaccion (la usan la pantalla y bin/anonimizar.php, para que las
     * dos hagan y anoten lo mismo). $origen dice desde donde se pidio («desde la pantalla», «por la linea de comandos»). Nada de lo que se
     * anota lleva datos personales. false si no existe o ya estaba anonimizado.
     */
    public function anonimizarYAuditar(int $id, string $origen): bool
    {
        return Database::transaccion(function () use ($id, $origen): bool {
            if (!$this->anonimizar($id)) {
                return false;
            }
            AuditoriaRepository::auditar('anonimizar', 'cliente', $id, sprintf(
                'Cliente #%d anonimizado (nombre, email y ciudad), %s; se puede deshacer durante %d días.',
                $id,
                $origen,
                self::PLAZO_DIAS
            ));

            return true;
        });
    }

    /**
     * Deshace la anonimizacion y lo anota, en la misma transaccion. false si no hay nada que deshacer o el plazo vencio.
     *
     * @throws PDOException si el email original lo tomo otro cliente (unique): no se cambia nada
     */
    public function deshacerYAuditar(int $id, string $origen): bool
    {
        return Database::transaccion(function () use ($id, $origen): bool {
            if (!(new RestauracionDeCliente())->deshacer($id)) {
                return false;
            }
            AuditoriaRepository::auditar('deshacer', 'cliente', $id, "Cliente #{$id}: se deshizo la anonimización, {$origen}.");

            return true;
        });
    }
}

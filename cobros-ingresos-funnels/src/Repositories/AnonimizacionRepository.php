<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Nucleo\Database;
use PDO;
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

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Anonimiza al cliente. false si no existe o ya estaba anonimizado (anonimizar dos veces no pisa los originales guardados).
     * El estado lo decide la propia sentencia con la fila bloqueada, no una lectura de antes: dos pedidos a la vez anonimizan una sola vez.
     */
    public function anonimizar(int $id): bool
    {
        return Database::transaccion(function () use ($id): bool {
            $fila = $this->db->prepare('SELECT nombre, email, ciudad FROM clientes WHERE id = :id AND anonimizado_en IS NULL FOR UPDATE');
            $fila->execute([':id' => $id]);
            $original = $fila->fetch();
            if ($original === false) {
                return false;
            }

            $auditoria = $this->db->prepare(
                "SELECT id, detalle FROM auditoria WHERE entidad = 'cliente' AND entidad_id = :id AND accion = 'crear' ORDER BY id LIMIT 1"
            );
            $auditoria->execute([':id' => $id]);
            $alta = $auditoria->fetch();

            $this->db->prepare(
                "INSERT INTO datos_anonimizados (cliente_id, nombre, email, ciudad, auditoria_id, auditoria_detalle, vence_en)
                 VALUES (:id, :nombre, :email, :ciudad, :aud_id, :aud_detalle, now() + make_interval(days => :dias))"
            )->execute([
                ':id' => $id, ':nombre' => $original['nombre'], ':email' => $original['email'], ':ciudad' => $original['ciudad'],
                ':aud_id' => $alta === false ? null : $alta['id'], ':aud_detalle' => $alta === false ? null : $alta['detalle'],
                ':dias' => self::PLAZO_DIAS,
            ]);

            $this->db->prepare(
                'INSERT INTO datos_anonimizados_funnel (usuario_id, cliente_id, nombre, email)
                 SELECT id, cliente_id, nombre, email FROM usuarios_funnel WHERE cliente_id = :id'
            )->execute([':id' => $id]);
            $this->db->prepare(
                "UPDATE usuarios_funnel SET nombre = 'Usuario anonimizado #' || id,
                                            email = 'anonimizado-funnel-' || id || '@anonimizado.invalid', anonimizado_en = now()
                 WHERE cliente_id = :id"
            )->execute([':id' => $id]);

            if ($alta !== false) {
                $this->db->prepare('UPDATE auditoria SET detalle = :detalle WHERE id = :aud')->execute([
                    ':detalle' => "Cliente #{$id} (datos personales anonimizados)", ':aud' => $alta['id'],
                ]);
            }

            $this->anonimizarLaAuditoriaDeLoCargado($id, (string) $original['nombre']);

            $this->db->prepare(
                'UPDATE clientes SET nombre = :nombre, email = :email, ciudad = :ciudad, anonimizado_en = now() WHERE id = :id'
            )->execute([':nombre' => self::nombreAnonimo($id), ':email' => self::emailAnonimo($id), ':ciudad' => self::CIUDAD_ANONIMA, ':id' => $id]);

            return true;
        });
    }

    /**
     * Saca el nombre del cliente de la auditoria de sus boletas, pagos y devoluciones de notas (migracion 024), guardando el detalle original
     * de cada entrada para poder deshacer. Solo las entradas de lo que es SUYO (se llega por el cliente de cada boleta, pago o nota) y solo
     * el fragmento exacto que escriben los controladores, con sus delimitadores: reemplazar el nombre suelto en todo el texto rompe «Boleta»
     * si el nombre es «Ana» y toca a quien se llame «Mariana». Si los controladores cambian ese texto, AnonimizarYLaAuditoriaTest falla.
     */
    private function anonimizarLaAuditoriaDeLoCargado(int $id, string $nombre): void
    {
        $anonimo = self::nombreAnonimo($id);
        $fragmentos = [
            " para {$nombre}: " => " para {$anonimo}: ",                    // BoletasController::nueva()
            " de {$nombre}: " => " de {$anonimo}: ",                        // PagosController::nuevo()
            " devueltos a {$nombre} el " => " devueltos a {$anonimo} el ",  // NotasCreditoController::devolver()
        ];

        $entradas = $this->db->prepare(
            "SELECT a.id, a.detalle FROM auditoria a
             WHERE (a.entidad = 'boleta' AND a.entidad_id IN (SELECT id FROM boletas WHERE cliente_id = :id))
                OR (a.entidad = 'pago' AND a.entidad_id IN (SELECT id FROM pagos WHERE cliente_id = :id))
                OR (a.entidad = 'nota_credito' AND a.entidad_id IN (SELECT id FROM notas_credito WHERE cliente_id = :id))"
        );
        $entradas->execute([':id' => $id]);

        $guardar = $this->db->prepare('INSERT INTO datos_anonimizados_auditoria (auditoria_id, cliente_id, detalle) VALUES (:aud, :id, :detalle)');
        $reescribir = $this->db->prepare('UPDATE auditoria SET detalle = :detalle WHERE id = :aud');
        foreach ($entradas->fetchAll() as $entrada) {
            $nuevo = str_replace(array_keys($fragmentos), array_values($fragmentos), (string) $entrada['detalle']);
            if ($nuevo === $entrada['detalle']) {
                continue;
            }
            $guardar->execute([':aud' => $entrada['id'], ':id' => $id, ':detalle' => $entrada['detalle']]);
            $reescribir->execute([':detalle' => $nuevo, ':aud' => $entrada['id']]);
        }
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
            if (!$this->deshacer($id)) {
                return false;
            }
            AuditoriaRepository::auditar('deshacer', 'cliente', $id, "Cliente #{$id}: se deshizo la anonimización, {$origen}.");

            return true;
        });
    }

    /**
     * Cuando vence el plazo para deshacer la anonimizacion del cliente: null si no esta anonimizado, o si el plazo ya paso (los originales
     * se purgaron, o estan por purgarse y ya no se devuelven).
     */
    public function deshacibleHasta(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT vence_en FROM datos_anonimizados WHERE cliente_id = :id AND vence_en > now()');
        $stmt->execute([':id' => $id]);
        $vence = $stmt->fetchColumn();

        return $vence === false ? null : (string) $vence;
    }

    /**
     * Deshace la anonimizacion: devuelve nombre, email y ciudad (y los del usuario del funnel y la entrada de auditoria) y borra lo guardado.
     * false si no hay nada que deshacer o el plazo vencio. Si el email original lo tomo otro cliente mientras tanto, lanza PDOException
     * (unique) y no cambia nada.
     *
     * @throws PDOException
     */
    public function deshacer(int $id): bool
    {
        return Database::transaccion(function () use ($id): bool {
            $stmt = $this->db->prepare('SELECT * FROM datos_anonimizados WHERE cliente_id = :id AND vence_en > now() FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $original = $stmt->fetch();
            if ($original === false) {
                return false;
            }

            $this->db->prepare(
                'UPDATE clientes SET nombre = :nombre, email = :email, ciudad = :ciudad, anonimizado_en = NULL WHERE id = :id'
            )->execute([':nombre' => $original['nombre'], ':email' => $original['email'], ':ciudad' => $original['ciudad'], ':id' => $id]);

            $this->db->prepare(
                'UPDATE usuarios_funnel u SET nombre = d.nombre, email = d.email, anonimizado_en = NULL
                 FROM datos_anonimizados_funnel d WHERE d.usuario_id = u.id AND d.cliente_id = :id'
            )->execute([':id' => $id]);

            if ($original['auditoria_id'] !== null) {
                $this->db->prepare('UPDATE auditoria SET detalle = :detalle WHERE id = :aud')->execute([
                    ':detalle' => $original['auditoria_detalle'], ':aud' => $original['auditoria_id'],
                ]);
            }

            // La auditoria de sus boletas, pagos y devoluciones vuelve a decir lo que decia (migracion 024).
            $this->db->prepare(
                'UPDATE auditoria a SET detalle = d.detalle FROM datos_anonimizados_auditoria d WHERE d.auditoria_id = a.id AND d.cliente_id = :id'
            )->execute([':id' => $id]);

            // ON DELETE CASCADE se lleva datos_anonimizados_funnel y datos_anonimizados_auditoria.
            $this->db->prepare('DELETE FROM datos_anonimizados WHERE cliente_id = :id')->execute([':id' => $id]);

            return true;
        });
    }

    /**
     * Borra los originales cuyo plazo vencio: desde ahi la anonimizacion es definitiva. Devuelve cuantos clientes. Es lo que corre
     * bin/purgar_anonimizados.php (cron, una vez al dia).
     */
    public function purgarVencidos(): int
    {
        return Database::transaccion(function (): int {
            $stmt = $this->db->prepare('DELETE FROM datos_anonimizados WHERE vence_en <= now()');
            $stmt->execute();

            return $stmt->rowCount();
        });
    }

    /** Cuantos clientes tienen guardados todavia sus originales con el plazo ya vencido, es decir, los que purgarVencidos() borraria ahora. Los que aun se pueden deshacer no cuentan. */
    public function pendientesDePurga(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM datos_anonimizados WHERE vence_en <= now()')->fetchColumn();
    }
}

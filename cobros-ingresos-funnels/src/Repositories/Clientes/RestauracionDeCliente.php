<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Repositories\Consultas;
use App\Nucleo\Database;
use PDOException;

/** Deshacer la anonimizacion de un cliente dentro del plazo (ver AnonimizacionRepository, que la hace y la anota). */
final class RestauracionDeCliente
{
    use Consultas;

    /**
     * Cuando vence el plazo para deshacer la anonimizacion del cliente: null si no esta anonimizado, o si el plazo ya paso (los originales
     * se purgaron, o estan por purgarse y ya no se devuelven).
     */
    public function deshacibleHasta(int $id): ?string
    {
        $vence = $this->valor('SELECT vence_en FROM datos_anonimizados WHERE cliente_id = :id AND vence_en > now()', [':id' => $id]);

        return $vence === null ? null : (string) $vence;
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
            $original = $this->fila('SELECT * FROM datos_anonimizados WHERE cliente_id = :id AND vence_en > now() FOR UPDATE', [':id' => $id]);
            if ($original === null) {
                return false;
            }

            $this->ejecutar(
                'UPDATE clientes SET nombre = :nombre, email = :email, ciudad = :ciudad, anonimizado_en = NULL WHERE id = :id',
                [':nombre' => $original['nombre'], ':email' => $original['email'], ':ciudad' => $original['ciudad'], ':id' => $id]
            );

            $this->ejecutar(
                'UPDATE usuarios_funnel u SET nombre = d.nombre, email = d.email, anonimizado_en = NULL
                 FROM datos_anonimizados_funnel d WHERE d.usuario_id = u.id AND d.cliente_id = :id',
                [':id' => $id]
            );

            if ($original['auditoria_id'] !== null) {
                $this->ejecutar('UPDATE auditoria SET detalle = :detalle WHERE id = :aud', [
                    ':detalle' => $original['auditoria_detalle'], ':aud' => $original['auditoria_id'],
                ]);
            }

            // La auditoria de sus boletas, pagos y devoluciones vuelve a decir lo que decia (migracion 024).
            (new AuditoriaAnonimizada())->restaurar($id);

            // ON DELETE CASCADE se lleva datos_anonimizados_funnel y datos_anonimizados_auditoria.
            $this->ejecutar('DELETE FROM datos_anonimizados WHERE cliente_id = :id', [':id' => $id]);

            return true;
        });
    }
}

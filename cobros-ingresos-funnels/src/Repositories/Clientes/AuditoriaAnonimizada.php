<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Nucleo\Database;
use PDO;

/**
 * La auditoria de lo que se cargo a un cliente (sus boletas, pagos y devoluciones) dice su nombre; al anonimizarlo se lo saca de ahi y,
 * al deshacer, se lo devuelve. Lo llama AnonimizacionRepository dentro de su transaccion.
 */
final class AuditoriaAnonimizada
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Saca el nombre del cliente de la auditoria de sus boletas, pagos y devoluciones de notas (migracion 024), guardando el detalle original
     * de cada entrada para poder deshacer. Solo las entradas de lo que es SUYO (se llega por el cliente de cada boleta, pago o nota) y solo
     * el fragmento exacto que escriben los controladores, con sus delimitadores: reemplazar el nombre suelto en todo el texto rompe «Boleta»
     * si el nombre es «Ana» y toca a quien se llame «Mariana». Si los controladores cambian ese texto, AnonimizarYLaAuditoriaTest falla.
     */
    public function ocultarNombre(int $id, string $nombre): void
    {
        $anonimo = AnonimizacionRepository::nombreAnonimo($id);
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

    /** Vuelve a dejar el detalle original en las entradas que ocultarNombre() reescribio, y devuelve cuantas. */
    public function restaurar(int $id): int
    {
        $stmt = $this->db->prepare(
            'UPDATE auditoria a SET detalle = d.detalle FROM datos_anonimizados_auditoria d WHERE d.auditoria_id = a.id AND d.cliente_id = :id'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount();
    }
}
